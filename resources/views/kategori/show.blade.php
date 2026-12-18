@extends('layouts.app')

@section('title', 'Detail Kategori')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="fw-bold mb-0">{{ $kategori->nama_kategori }}</h3>
        <small class="text-muted">Slug: <code>{{ $kategori->slug }}</code></small>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.kategori.edit', $kategori) }}" class="btn btn-warning">Edit</a>
        <a href="{{ route('admin.kategori.index') }}" class="btn btn-outline-secondary">Kembali</a>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <strong>Deskripsi:</strong>
        <p class="mb-0 mt-1">{{ $kategori->deskripsi ?: 'Belum ada deskripsi.' }}</p>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Daftar Buku ({{ $kategori->buku->count() }})</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>Kode</th>
                    <th>Judul</th>
                    <th>Penulis</th>
                    <th>Penerbit</th>
                    <th>Stok</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kategori->buku as $b)
                    <tr>
                        <td>{{ $b->kode_buku }}</td>
                        <td><a href="{{ route('admin.buku.show', $b) }}">{{ $b->judul }}</a></td>
                        <td>{{ $b->penulis }}</td>
                        <td>{{ $b->penerbit?->nama_penerbit ?? '-' }}</td>
                        <td>{{ $b->stok }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-3">Belum ada buku pada kategori ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection