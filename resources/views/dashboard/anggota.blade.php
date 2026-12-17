@extends('layouts.app')

@section('title', 'Dashboard Anggota')

@section('content')
<div class="mb-4">
    <h3 class="fw-bold mb-1">Dashboard Anggota</h3>
    <p class="text-muted mb-0">
        Selamat datang, {{ auth()->user()->name }}
        @if ($anggota)
            ({{ $anggota->kode_anggota }})
        @endif
    </p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Status Keanggotaan</div>
            <div class="fs-4 fw-bold text-success text-uppercase">{{ $anggota?->status ?? '-' }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Buku Aktif Dipinjam</div>
            <div class="fs-4 fw-bold text-primary">{{ $bukuAktif }} / 3</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Tarif Denda Keterlambatan</div>
            <div class="fs-4 fw-bold text-danger">Rp1.000 / hari</div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Riwayat Peminjaman Saya</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>Kode</th>
                    <th>Judul Buku</th>
                    <th>Tgl Pinjam</th>
                    <th>Jatuh Tempo</th>
                    <th>Denda</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($peminjaman as $item)
                    @php
                        $badge = match ($item->status) {
                            'dipinjam' => 'warning text-dark',
                            'terlambat' => 'danger',
                            default => 'success',
                        };
                    @endphp
                    <tr>
                        <td class="fw-semibold">{{ $item->kode_peminjaman }}</td>
                        <td>
                            <ul class="mb-0 ps-3">
                                @foreach ($item->detailPeminjaman as $detail)
                                    <li>{{ $detail->buku?->judul ?? '-' }} ({{ $detail->jumlah }})</li>
                                @endforeach
                            </ul>
                        </td>
                        <td>{{ $item->tanggal_pinjam?->format('d/m/Y') }}</td>
                        <td>{{ $item->tanggal_jatuh_tempo?->format('d/m/Y') }}</td>
                        <td>Rp{{ number_format($item->total_denda, 0, ',', '.') }}</td>
                        <td><span class="badge bg-{{ $badge }} text-uppercase">{{ $item->status }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-3">Belum ada riwayat peminjaman.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($peminjaman instanceof \Illuminate\Pagination\AbstractPaginator && $peminjaman->hasPages())
        <div class="card-footer bg-white">
            {{ $peminjaman->links() }}
        </div>
    @endif
</div>
@endsection