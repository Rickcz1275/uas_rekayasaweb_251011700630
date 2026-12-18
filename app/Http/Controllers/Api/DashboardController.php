<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PeminjamanResource;
use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Kategori;
use App\Models\Peminjaman;
use App\Models\Penerbit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function ringkasan(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            $peminjamanTerbaru = Peminjaman::with(['anggota', 'detailPeminjaman.buku'])
                ->latest('tanggal_pinjam')
                ->latest('id')
                ->take(5)
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Ringkasan dashboard admin berhasil diambil.',
                'data' => [
                    'role' => 'admin',
                    'statistik' => [
                        'total_buku' => Buku::count(),
                        'total_kategori' => Kategori::count(),
                        'total_penerbit' => Penerbit::count(),
                        'total_anggota' => Anggota::count(),
                        'peminjaman_aktif' => Peminjaman::whereIn('status', ['dipinjam', 'terlambat'])->count(),
                    ],
                    'peminjaman_terbaru' => PeminjamanResource::collection($peminjamanTerbaru)->resolve($request),
                ],
            ], 200);
        }

        $anggota = $user->anggota;
        $bukuAktif = $anggota ? $anggota->jumlahBukuAktif() : 0;
        $peminjaman = $anggota
            ? Peminjaman::with(['detailPeminjaman.buku'])
                ->where('anggota_id', $anggota->id)
                ->latest('tanggal_pinjam')
                ->latest('id')
                ->take(5)
                ->get()
            : collect();

        return response()->json([
            'success' => true,
            'message' => 'Ringkasan dashboard anggota berhasil diambil.',
            'data' => [
                'role' => 'anggota',
                'anggota' => [
                    'kode_anggota' => $anggota?->kode_anggota,
                    'status' => $anggota?->status ?? '-',
                    'buku_aktif' => $bukuAktif,
                    'maks_buku' => 3,
                ],
                'peminjaman_terbaru' => PeminjamanResource::collection($peminjaman)->resolve($request),
            ],
        ], 200);
    }
}