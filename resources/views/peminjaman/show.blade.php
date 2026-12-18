@extends('layouts.app')

@section('title', 'Detail Peminjaman')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="fw-bold mb-0">{{ $peminjaman->kode_peminjaman }}</h3>
        <small class="text-muted">Dicatat oleh: {{ $peminjaman->petugas?->name ?? '-' }}</small>
    </div>
    <a href="{{ route('admin.peminjaman.index') }}" class="btn btn-outline-secondary">&larr; Kembali</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Informasi Transaksi</div>
            <div class="card-body">
                @php
                    $isOverdue = $peminjaman->status !== 'kembali' && $hariTerlambatEstimasi > 0;
                    $statusTampil = $isOverdue ? 'terlambat' : $peminjaman->status;
                    $badge = match ($statusTampil) {
                        'dipinjam' => 'warning text-dark',
                        'terlambat' => 'danger',
                        default => 'success',
                    };
                @endphp
                <table class="table table-sm mb-0">
                    <tr><th width="160">Anggota</th><td>{{ $peminjaman->anggota?->nama_lengkap }} ({{ $peminjaman->anggota?->kode_anggota }})</td></tr>
                    <tr><th>Tanggal Pinjam</th><td>{{ $peminjaman->tanggal_pinjam?->format('d/m/Y') }}</td></tr>
                    <tr><th>Jatuh Tempo</th><td>{{ $peminjaman->tanggal_jatuh_tempo?->format('d/m/Y') }}</td></tr>
                    <tr><th>Tanggal Kembali</th><td>{{ $peminjaman->tanggal_kembali?->format('d/m/Y') ?? '-' }}</td></tr>
                    <tr><th>Status</th><td><span class="badge bg-{{ $badge }} text-uppercase">{{ $statusTampil }}</span></td></tr>
                    <tr><th>Total Denda</th><td class="fw-bold text-danger">Rp{{ number_format($peminjaman->total_denda, 0, ',', '.') }}</td></tr>
                    <tr><th>Catatan</th><td>{{ $peminjaman->catatan ?: '-' }}</td></tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Proses Pengembalian</div>
            <div class="card-body">
                @if ($peminjaman->detailPeminjaman->where('status_item', 'dipinjam')->isNotEmpty())
                    @if ($hariTerlambatEstimasi > 0)
                        <div class="alert alert-danger small">
                            Terlambat <strong>{{ $hariTerlambatEstimasi }} hari</strong> dari jatuh tempo.
                            Estimasi denda hari ini: <strong>Rp{{ number_format($estimasiDenda, 0, ',', '.') }}</strong>.
                        </div>
                    @else
                        <div class="alert alert-success small">
                            Masih dalam batas waktu pengembalian (denda Rp0 bila dikembalikan hari ini).
                        </div>
                    @endif

                    <form action="{{ route('admin.peminjaman.kembalikan', $peminjaman) }}" method="POST"
                          onsubmit="return confirm('Konfirmasi pengembalian seluruh buku pada transaksi ini?')">
                        @csrf
                        <div class="mb-3">
                            <label for="tanggal_kembali" class="form-label">Tanggal Pengembalian</label>
                            <input type="date" id="tanggal_kembali" name="tanggal_kembali"
                                   value="{{ old('tanggal_kembali', today()->toDateString()) }}"
                                   min="{{ $peminjaman->tanggal_pinjam?->toDateString() }}"
                                   class="form-control @error('tanggal_kembali') is-invalid @enderror" required>
                            @error('tanggal_kembali') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <small class="text-muted">Denda Rp1.000/hari/buku dihitung otomatis di server.</small>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Proses Pengembalian & Tambah Stok</button>
                    </form>
                @else
                    <div class="alert alert-success mb-0">
                        Seluruh buku pada transaksi ini sudah dikembalikan pada
                        <strong>{{ $peminjaman->tanggal_kembali?->format('d/m/Y') }}</strong>.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Daftar Buku Dipinjam</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>Kode</th>
                    <th>Judul Buku</th>
                    <th>Kategori</th>
                    <th>Jumlah</th>
                    <th>Tgl Kembali</th>
                    <th>Denda Item</th>
                    <th>Status Item</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($peminjaman->detailPeminjaman as $detail)
                    <tr>
                        <td><code>{{ $detail->buku?->kode_buku ?? '-' }}</code></td>
                        <td class="fw-semibold">{{ $detail->buku?->judul ?? '-' }}</td>
                        <td>{{ $detail->buku?->kategori?->nama_kategori ?? '-' }}</td>
                        <td>{{ $detail->jumlah }}</td>
                        <td>{{ $detail->tanggal_kembali_item?->format('d/m/Y') ?? '-' }}</td>
                        <td>Rp{{ number_format($detail->denda_item, 0, ',', '.') }}</td>
                        <td>
                            <span class="badge bg-{{ $detail->status_item === 'kembali' ? 'success' : 'warning text-dark' }} text-uppercase">
                                {{ $detail->status_item }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection