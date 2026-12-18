<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePeminjamanRequest;
use App\Http\Resources\PeminjamanResource;
use App\Models\Anggota;
use App\Models\Buku;
use App\Models\DetailPeminjaman;
use App\Models\Peminjaman;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeminjamanController extends Controller
{
    public const MAKS_BUKU_AKTIF = 3;
    public const DENDA_PER_HARI = 1000;

    public function index(Request $request): JsonResponse
    {
        $status = trim((string) $request->query('status', ''));
        $perPage = min(50, max(1, (int) $request->query('per_page', 10)));

        $peminjaman = Peminjaman::with(['anggota', 'petugas', 'detailPeminjaman.buku'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('tanggal_pinjam')
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Daftar peminjaman berhasil diambil.',
            'data' => PeminjamanResource::collection($peminjaman->items())->resolve($request),
            'meta' => [
                'current_page' => $peminjaman->currentPage(),
                'last_page' => $peminjaman->lastPage(),
                'per_page' => $peminjaman->perPage(),
                'total' => $peminjaman->total(),
            ],
        ], 200);
    }

    public function store(StorePeminjamanRequest $request): JsonResponse
    {
        $data = $request->validated();
        $bukuIds = array_values(array_unique(array_map('intval', $data['buku_ids'])));

        $peminjaman = DB::transaction(function () use ($data, $bukuIds) {
            $anggota = Anggota::whereKey($data['anggota_id'])->lockForUpdate()->firstOrFail();

            if ($anggota->status !== 'aktif') {
                throw ValidationException::withMessages([
                    'anggota_id' => ['Anggota berstatus nonaktif tidak dapat melakukan peminjaman.'],
                ]);
            }

            $bukuAktif = (int) $anggota->detailPeminjaman()
                ->where('status_item', 'dipinjam')
                ->sum('jumlah');

            if ($bukuAktif + count($bukuIds) > self::MAKS_BUKU_AKTIF) {
                $sisaKuota = max(0, self::MAKS_BUKU_AKTIF - $bukuAktif);
                throw ValidationException::withMessages([
                    'buku_ids' => ["Batas maksimal 3 buku aktif terlampaui. {$anggota->nama_lengkap} sedang meminjam {$bukuAktif} buku (sisa kuota: {$sisaKuota} buku)."],
                ]);
            }

            $bukuDipilih = Buku::whereIn('id', $bukuIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($bukuIds as $id) {
                $buku = $bukuDipilih->get($id);
                if (! $buku || $buku->stok < 1) {
                    $judul = $buku?->judul ?? 'Buku';
                    throw ValidationException::withMessages([
                        'buku_ids' => ["Stok \"{$judul}\" sedang habis sehingga tidak dapat dipinjam."],
                    ]);
                }
            }

            $peminjaman = Peminjaman::create([
                'kode_peminjaman' => $this->generateKodePeminjaman(),
                'anggota_id' => $anggota->id,
                'petugas_id' => Auth::id(),
                'tanggal_pinjam' => $data['tanggal_pinjam'],
                'tanggal_jatuh_tempo' => $data['tanggal_jatuh_tempo'],
                'status' => 'dipinjam',
                'total_denda' => 0,
                'catatan' => $data['catatan'] ?? null,
            ]);

            foreach ($bukuIds as $id) {
                DetailPeminjaman::create([
                    'peminjaman_id' => $peminjaman->id,
                    'buku_id' => $id,
                    'jumlah' => 1,
                    'denda_item' => 0,
                    'status_item' => 'dipinjam',
                ]);

                $bukuDipilih->get($id)->decrement('stok', 1);
            }

            return $peminjaman;
        });

        $peminjaman->load(['anggota', 'petugas', 'detailPeminjaman.buku']);

        return response()->json([
            'success' => true,
            'message' => "Peminjaman {$peminjaman->kode_peminjaman} berhasil dibuat dan stok buku telah dikurangi.",
            'data' => (new PeminjamanResource($peminjaman))->resolve($request),
        ], 201);
    }

    public function kembalikan(Request $request, Peminjaman $peminjaman): JsonResponse
    {
        $validated = $request->validate([
            'tanggal_kembali' => [
                'nullable',
                'date',
                'after_or_equal:' . Carbon::parse($peminjaman->tanggal_pinjam)->toDateString(),
            ],
        ], [
            'tanggal_kembali.date' => 'Format tanggal kembali tidak valid.',
            'tanggal_kembali.after_or_equal' => 'Tanggal kembali tidak boleh sebelum tanggal pinjam.',
        ]);

        $tanggalKembali = $validated['tanggal_kembali'] ?? today()->toDateString();

        $hasil = DB::transaction(function () use ($peminjaman, $tanggalKembali) {
            $trx = Peminjaman::whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();
            $detailAktif = $trx->detailPeminjaman()->where('status_item', 'dipinjam')->get();

            if ($detailAktif->isEmpty()) {
                return null;
            }

            $jatuhTempo = Carbon::parse($trx->tanggal_jatuh_tempo)->startOfDay();
            $tglKembali = Carbon::parse($tanggalKembali)->startOfDay();
            $hariTerlambat = $tglKembali->greaterThan($jatuhTempo)
                ? (int) $jatuhTempo->diffInDays($tglKembali)
                : 0;

            $totalDendaBaru = 0;

            foreach ($detailAktif as $detail) {
                $dendaItem = $hariTerlambat * self::DENDA_PER_HARI * $detail->jumlah;

                $detail->update([
                    'tanggal_kembali_item' => $tglKembali->toDateString(),
                    'denda_item' => $dendaItem,
                    'status_item' => 'kembali',
                ]);

                Buku::whereKey($detail->buku_id)
                    ->lockForUpdate()
                    ->first()
                    ?->increment('stok', $detail->jumlah);

                $totalDendaBaru += $dendaItem;
            }

            $catatan = $trx->catatan;
            if ($hariTerlambat > 0) {
                $infoDenda = "Terlambat {$hariTerlambat} hari x Rp1.000/hari/buku.";
                $catatan = $catatan ? "{$catatan} | {$infoDenda}" : $infoDenda;
            }

            $trx->update([
                'tanggal_kembali' => $tglKembali->toDateString(),
                'status' => 'kembali',
                'total_denda' => $trx->total_denda + $totalDendaBaru,
                'catatan' => $catatan,
            ]);

            return ['trx' => $trx, 'hari' => $hariTerlambat, 'denda' => $totalDendaBaru];
        });

        if ($hasil === null) {
            return response()->json([
                'success' => false,
                'message' => 'Seluruh buku pada transaksi ini sudah dikembalikan sebelumnya.',
                'data' => null,
            ], 422);
        }

        $hasil['trx']->load(['anggota', 'petugas', 'detailPeminjaman.buku']);

        return response()->json([
            'success' => true,
            'message' => $hasil['hari'] > 0
                ? "Pengembalian berhasil. Terlambat {$hasil['hari']} hari, denda Rp" . number_format($hasil['denda'], 0, ',', '.') . '.'
                : 'Pengembalian tepat waktu berhasil (denda Rp0).',
            'data' => (new PeminjamanResource($hasil['trx']))->resolve($request),
        ], 200);
    }

    private function generateKodePeminjaman(): string
    {
        $prefix = 'PJM-' . date('Y') . '-';
        $last = Peminjaman::where('kode_peminjaman', 'like', "{$prefix}%")
            ->orderByDesc('kode_peminjaman')
            ->value('kode_peminjaman');

        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        do {
            $kode = $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (Peminjaman::where('kode_peminjaman', $kode)->exists());

        return $kode;
    }
}