<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Kategori;
use App\Models\Peminjaman;
use App\Models\Penerbit;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function admin(): View
    {
        $totalBuku = Buku::count();
        $totalKategori = Kategori::count();
        $totalPenerbit = Penerbit::count();
        $totalAnggota = Anggota::count();
        $peminjamanAktif = Peminjaman::whereIn('status', ['dipinjam', 'terlambat'])->count();

        $peminjamanTerbaru = Peminjaman::with(['anggota', 'detailPeminjaman.buku'])
            ->latest('tanggal_pinjam')
            ->take(5)
            ->get();

        return view('dashboard.admin', compact(
            'totalBuku',
            'totalKategori',
            'totalPenerbit',
            'totalAnggota',
            'peminjamanAktif',
            'peminjamanTerbaru'
        ));
    }

    public function anggota(Request $request): View
    {
        $anggota = $request->user()->anggota;
        $bukuAktif = $anggota ? $anggota->jumlahBukuAktif() : 0;

        $peminjaman = $anggota
            ? Peminjaman::with(['detailPeminjaman.buku'])
                ->where('anggota_id', $anggota->id)
                ->latest('tanggal_pinjam')
                ->paginate(5)
            : collect();

        return view('dashboard.anggota', compact('anggota', 'bukuAktif', 'peminjaman'));
    }
}