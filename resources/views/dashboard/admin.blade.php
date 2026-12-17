@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
<div class="mb-4">
    <h3 class="fw-bold mb-1">Dashboard Admin (Pustakawan)</h3>
    <p class="text-muted mb-0">Selamat datang, {{ auth()->user()->name }}.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-2">
        <div class="card border-0 shadow-sm text-center p-3">
            <div class="text-muted small">Buku</div>
            <div class="fs-3 fw-bold text-primary">{{ $totalBuku }}</div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card border-0 shadow-sm text-center p-3">
            <div class="text-muted small">Kategori</div>
            <div class="fs-3 fw-bold text-primary">{{ $totalKategori }}</div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card border-0 shadow-sm text-center p-3">
            <div class="text-muted small">Penerbit</div>
            <div class="fs-3 fw-bold text-primary">{{ $totalPenerbit }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm text-center p-3">
            <div class="text-muted small">Anggota</div>
            <div class="fs-3 fw-bold text-success">{{ $totalAnggota }}</div>
        </div>
    </div>
    <div class="col-12 col-md-3">
        <div class="card border-0 shadow-sm text-center p-3">
            <div class="text-muted small">Peminjaman Aktif</div>
            <div class="fs-3 fw-bold text-warning">{{ $peminjamanAktif }}</div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">5 Peminjaman Terbaru</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>Kode</th>
                    <th>Anggota</th>
                    <th>Tgl Pinjam</th>
                    <th>Jatuh Tempo</th>
                    <th>Buku</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($peminjamanTerbaru as $item)
                    @php
                        $badge = match ($item->status) {
                            'dipinjam' => 'warning text-dark',
                            'terlambat' => 'danger',
                            default => 'success',
                        };
                    @endphp
                    <tr>
                        <td class="fw-semibold">{{ $item->kode_peminjaman }}</td>
                        <td>{{ $item->anggota?->nama_lengkap ?? '-' }}</td>
                        <td>{{ $item->tanggal_pinjam?->format('d/m/Y') }}</td>
                        <td>{{ $item->tanggal_jatuh_tempo?->format('d/m/Y') }}</td>
                        <td>{{ $item->detailPeminjaman->sum('jumlah') }} buku</td>
                        <td><span class="badge bg-{{ $badge }} text-uppercase">{{ $item->status }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-3">Belum ada transaksi peminjaman.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection