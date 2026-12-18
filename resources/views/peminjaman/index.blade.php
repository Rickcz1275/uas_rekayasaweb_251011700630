@extends('layouts.app')

@section('title', 'Kelola Peminjaman')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="fw-bold mb-0">Data Peminjaman</h3>
        <small class="text-muted">Aturan: maksimal 3 buku aktif per anggota, denda Rp1.000/hari/buku.</small>
    </div>
    <a href="{{ route('admin.peminjaman.create') }}" class="btn btn-primary">+ Catat Peminjaman</a>
</div>

<form method="GET" action="{{ route('admin.peminjaman.index') }}" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="text" name="q" value="{{ $search }}" class="form-control"
               placeholder="Cari kode peminjaman, nama, atau kode anggota...">
    </div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="">-- Semua Status --</option>
            <option value="dipinjam" @selected($status === 'dipinjam')>Dipinjam</option>
            <option value="terlambat" @selected($status === 'terlambat')>Terlambat</option>
            <option value="kembali" @selected($status === 'kembali')>Kembali</option>
        </select>
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-outline-primary">Filter</button>
        @if ($search !== '' || $status !== '')
            <a href="{{ route('admin.peminjaman.index') }}" class="btn btn-outline-secondary">Reset</a>
        @endif
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>Kode</th>
                    <th>Anggota</th>
                    <th>Buku</th>
                    <th>Pinjam / Tempo</th>
                    <th>Denda</th>
                    <th>Status</th>
                    <th width="160">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($peminjaman as $item)
                    @php
                        $isOverdue = $item->status !== 'kembali'
                            && $item->tanggal_jatuh_tempo
                            && \Carbon\Carbon::parse($item->tanggal_jatuh_tempo)->startOfDay()->lt(today());
                        $statusTampil = $isOverdue ? 'terlambat' : $item->status;
                        $badge = match ($statusTampil) {
                            'dipinjam' => 'warning text-dark',
                            'terlambat' => 'danger',
                            default => 'success',
                        };
                    @endphp
                    <tr>
                        <td class="fw-semibold">{{ $item->kode_peminjaman }}</td>
                        <td>
                            <div>{{ $item->anggota?->nama_lengkap ?? '-' }}</div>
                            <small class="text-muted">{{ $item->anggota?->kode_anggota ?? '-' }}</small>
                        </td>
                        <td>{{ $item->detailPeminjaman->sum('jumlah') }} buku</td>
                        <td>
                            <div class="small">{{ $item->tanggal_pinjam?->format('d/m/Y') }}</div>
                            <small class="text-muted">s/d {{ $item->tanggal_jatuh_tempo?->format('d/m/Y') }}</small>
                        </td>
                        <td>Rp{{ number_format($item->total_denda, 0, ',', '.') }}</td>
                        <td><span class="badge bg-{{ $badge }} text-uppercase">{{ $statusTampil }}</span></td>
                        <td>
                            <a href="{{ route('admin.peminjaman.show', $item) }}" class="btn btn-sm btn-outline-primary">
                                Detail
                            </a>
                            @if ($item->status === 'kembali')
                                <form action="{{ route('admin.peminjaman.destroy', $item) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Hapus riwayat {{ $item->kode_peminjaman }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada data peminjaman.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($peminjaman->hasPages())
        <div class="card-footer bg-white">{{ $peminjaman->links() }}</div>
    @endif
</div>
@endsection