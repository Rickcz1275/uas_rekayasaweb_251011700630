<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePeminjamanRequest;
use App\Models\Anggota;
use App\Models\Buku;
use App\Models\DetailPeminjaman;
use App\Models\Peminjaman;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PeminjamanController extends Controller
{
    public const MAKS_BUKU_AKTIF = 3;
    public const DENDA_PER_HARI = 1000;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        $peminjaman = Peminjaman::with(['anggota', 'petugas', 'detailPeminjaman.buku'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('kode_peminjaman', 'like', "%{$search}%")
                        ->orWhereHas('anggota', function ($agt) use ($search) {
                            $agt->where('nama_lengkap', 'like', "%{$search}%")
                                ->orWhere('kode_anggota', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status !== '', function ($query) use ($status) {
                if ($status === 'terlambat') {
                    $query->where(function ($q) {
                        $q->where('status', 'terlambat')
                            ->orWhere(function ($sub) {
                                $sub->where('status', 'dipinjam')
                                    ->whereDate('tanggal_jatuh_tempo', '<', today());
                            });
                    });
                } else {
                    $query->where('status', $status);
                }
            })
            ->latest('tanggal_pinjam')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('peminjaman.index', compact('peminjaman', 'search', 'status'));
    }

    public function create(): View
    {
        $anggotaList = Anggota::where('status', 'aktif')
            ->with(['detailPeminjaman' => fn ($q) => $q->where('status_item', 'dipinjam')])
            ->orderBy('nama_lengkap')
            ->get();

        $bukuList = Buku::with('kategori')
            ->where('stok', '>', 0)
            ->orderBy('judul')
            ->get();

        return view('peminjaman.create', compact('anggotaList', 'bukuList'));
    }

    public function store(StorePeminjamanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $bukuIds = array_values(array_unique(array_map('intval', $data['buku_ids'])));

        $peminjaman = DB::transaction(function () use ($data, $bukuIds) {
            $anggota = Anggota::whereKey($data['anggota_id'])->lockForUpdate()->firstOrFail();

            if ($anggota->status !== 'aktif') {
                throw ValidationException::withMessages([
                    'anggota_id' => 'Anggota berstatus nonaktif tidak dapat melakukan peminjaman.',
                ]);
            }

            $bukuAktif = (int) $anggota->detailPeminjaman()
                ->where('status_item', 'dipinjam')
                ->sum('jumlah');

            $totalSetelahPinjam = $bukuAktif + count($bukuIds);
            if ($totalSetelahPinjam > self::MAKS_BUKU_AKTIF) {
                $sisaKuota = max(0, self::MAKS_BUKU_AKTIF - $bukuAktif);
                throw ValidationException::withMessages([
                    'buku_ids' => "Batas maksimal 3 buku aktif terlampaui. {$anggota->nama_lengkap} sedang meminjam {$bukuAktif} buku (sisa kuota: {$sisaKuota} buku).",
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
                        'buku_ids' => "Stok \"{$judul}\" sedang habis sehingga tidak dapat dipinjam.",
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

        return redirect()
            ->route('admin.peminjaman.show', $peminjaman)
            ->with('success', "Peminjaman {$peminjaman->kode_peminjaman} berhasil dicatat dan stok buku telah dikurangi.");
    }

    public function show(Peminjaman $peminjaman): View
    {
        $peminjaman->load(['anggota.user', 'petugas', 'detailPeminjaman.buku.kategori']);

        $jatuhTempo = Carbon::parse($peminjaman->tanggal_jatuh_tempo)->startOfDay();
        $hariIni = Carbon::today();
        $itemBelumKembali = $peminjaman->detailPeminjaman->where('status_item', 'dipinjam');

        $hariTerlambatEstimasi = ($itemBelumKembali->isNotEmpty() && $hariIni->greaterThan($jatuhTempo))
            ? (int) $jatuhTempo->diffInDays($hariIni)
            : 0;

        $estimasiDenda = $hariTerlambatEstimasi * self::DENDA_PER_HARI * (int) $itemBelumKembali->sum('jumlah');

        return view('peminjaman.show', compact('peminjaman', 'hariTerlambatEstimasi', 'estimasiDenda'));
    }

    public function kembalikan(Request $request, Peminjaman $peminjaman): RedirectResponse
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

            return [
                'hari' => $hariTerlambat,
                'denda' => $totalDendaBaru,
            ];
        });

        if ($hasil === null) {
            return back()->with('error', 'Seluruh buku pada transaksi ini sudah dikembalikan sebelumnya.');
        }

        $pesan = $hasil['hari'] > 0
            ? 'Pengembalian berhasil. Terlambat ' . $hasil['hari'] . ' hari, denda Rp' . number_format($hasil['denda'], 0, ',', '.') . '. Stok buku telah ditambah kembali.'
            : 'Pengembalian tepat waktu berhasil (denda Rp0). Stok buku telah ditambah kembali.';

        return redirect()
            ->route('admin.peminjaman.show', $peminjaman)
            ->with('success', $pesan);
    }

    public function destroy(Peminjaman $peminjaman): RedirectResponse
    {
        if ($peminjaman->detailPeminjaman()->where('status_item', 'dipinjam')->exists()) {
            return back()->with('error', 'Peminjaman yang masih aktif tidak dapat dihapus. Proses pengembalian buku terlebih dahulu.');
        }

        $peminjaman->delete();

        return redirect()
            ->route('admin.peminjaman.index')
            ->with('success', 'Riwayat peminjaman berhasil dihapus.');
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