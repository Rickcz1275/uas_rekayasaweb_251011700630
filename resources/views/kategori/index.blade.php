@extends('layouts.app')

@section('title', 'Kelola Kategori')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="fw-bold mb-0">Data Kategori</h3>
        <small class="text-muted">Kelola pengelompokan buku perpustakaan.</small>
    </div>
    <a href="{{ route('admin.kategori.create') }}" class="btn btn-primary">+ Tambah Kategori</a>
</div>

<form method="GET" action="{{ route('admin.kategori.index') }}" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="text" name="q" value="{{ $search }}" class="form-control"
               placeholder="Cari nama atau deskripsi kategori...">
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-outline-primary">Cari</button>
        @if ($search !== '')
            <a href="{{ route('admin.kategori.index') }}" class="btn btn-outline-secondary">Reset</a>
        @endif
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th width="60">#</th>
                    <th>Nama Kategori</th>
                    <th>Slug</th>
                    <th>Jumlah Buku</th>
                    <th>Deskripsi</th>
                    <th width="200">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kategori as $item)
                    <tr>
                        <td>{{ $kategori->firstItem() + $loop->index }}</td>
                        <td class="fw-semibold">{{ $item->nama_kategori }}</td>
                        <td><code>{{ $item->slug }}</code></td>
                        <td><span class="badge bg-info text-dark">{{ $item->buku_count }} buku</span></td>
                        <td>{{ \Illuminate\Support\Str::limit($item->deskripsi, 50) ?: '-' }}</td>
                        <td>
                            <a href="{{ route('admin.kategori.show', $item) }}" class="btn btn-sm btn-outline-info">Detail</a>
                            <a href="{{ route('admin.kategori.edit', $item) }}" class="btn btn-sm btn-outline-warning">Edit</a>
                            <form action="{{ route('admin.kategori.destroy', $item) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Hapus kategori {{ $item->nama_kategori }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Belum ada data kategori.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($kategori->hasPages())
        <div class="card-footer bg-white">{{ $kategori->links() }}</div>
    @endif
</div>
@endsection