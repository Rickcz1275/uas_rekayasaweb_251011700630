@extends('layouts.app')

@section('title', 'Kelola Buku')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="fw-bold mb-0">Data Buku</h3>
        <small class="text-muted">Kelola koleksi buku beserta sampul dan stok.</small>
    </div>
    <a href="{{ route('admin.buku.create') }}" class="btn btn-primary">+ Tambah Buku</a>
</div>

<form method="GET" action="{{ route('admin.buku.index') }}" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="text" name="q" value="{{ $search }}" class="form-control"
               placeholder="Cari kode, judul, atau penulis...">
    </div>
    <div class="col-md-3">
        <select name="kategori_id" class="form-select">
            <option value="">-- Semua Kategori --</option>
            @foreach ($kategoriList as $kat)
                <option value="{{ $kat->id }}" @selected((string) $kategoriId === (string) $kat->id)>
                    {{ $kat->nama_kategori }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-outline-primary">Filter</button>
        @if ($search !== '' || $kategoriId)
            <a href="{{ route('admin.buku.index') }}" class="btn btn-outline-secondary">Reset</a>
        @endif
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th width="70">Sampul</th>
                    <th>Kode / Judul</th>
                    <th>Kategori</th>
                    <th>Penerbit</th>
                    <th>Tahun</th>
                    <th>Stok</th>
                    <th width="200">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($buku as $item)
                    <tr>
                        <td>
                            @if ($item->sampul)
                                <img src="{{ asset('storage/' . $item->sampul) }}" alt="{{ $item->judul }}"
                                     class="rounded object-fit-cover" style="width: 46px; height: 64px;">
                            @else
                                <div class="bg-secondary-subtle text-muted rounded d-flex align-items-center justify-content-center small"
                                     style="width: 46px; height: 64px;">N/A</div>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $item->judul }}</div>
                            <small class="text-muted">{{ $item->kode_buku }} &bull; {{ $item->penulis }}</small>
                        </td>
                        <td>{{ $item->kategori?->nama_kategori ?? '-' }}</td>
                        <td>{{ $item->penerbit?->nama_penerbit ?? '-' }}</td>
                        <td>{{ $item->tahun_terbit }}</td>
                        <td>
                            <span class="badge bg-{{ $item->stok > 0 ? 'success' : 'danger' }}">
                                {{ $item->stok }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('admin.buku.show', $item) }}" class="btn btn-sm btn-outline-info">Detail</a>
                            <a href="{{ route('admin.buku.edit', $item) }}" class="btn btn-sm btn-outline-warning">Edit</a>
                            <form action="{{ route('admin.buku.destroy', $item) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Hapus buku {{ $item->judul }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Data buku tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($buku->hasPages())
        <div class="card-footer bg-white">{{ $buku->links() }}</div>
    @endif
</div>
@endsection