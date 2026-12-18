@extends('layouts.app')

@section('title', 'Detail Buku')

@section('content')
<div class="mb-3">
    <a href="{{ auth()->user()->isAdmin() ? route('admin.buku.index') : route('anggota.katalog') }}"
       class="btn btn-sm btn-outline-secondary">&larr; Kembali</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <div class="row g-4">
            <div class="col-md-3 text-center">
                @if ($buku->sampul)
                    <img src="{{ asset('storage/' . $buku->sampul) }}" alt="{{ $buku->judul }}"
                         class="img-fluid rounded shadow-sm" style="max-height: 300px; object-fit: cover;">
                @else
                    <div class="bg-secondary-subtle text-muted rounded d-flex align-items-center justify-content-center"
                         style="height: 280px;">Belum ada sampul</div>
                @endif
            </div>
            <div class="col-md-9">
                <span class="badge bg-primary mb-2">{{ $buku->kategori?->nama_kategori ?? '-' }}</span>
                <h3 class="fw-bold mb-1">{{ $buku->judul }}</h3>
                <p class="text-muted mb-3">Penulis: {{ $buku->penulis }}</p>

                <table class="table table-sm w-auto">
                    <tr><th class="pe-4">Kode Buku</th><td><code>{{ $buku->kode_buku }}</code></td></tr>
                    <tr><th class="pe-4">ISBN</th><td>{{ $buku->isbn ?: '-' }}</td></tr>
                    <tr><th class="pe-4">Penerbit</th><td>{{ $buku->penerbit?->nama_penerbit ?? '-' }}</td></tr>
                    <tr><th class="pe-4">Tahun Terbit</th><td>{{ $buku->tahun_terbit }}</td></tr>
                    <tr>
                        <th class="pe-4">Stok Tersedia</th>
                        <td>
                            <span class="badge bg-{{ $buku->stok > 0 ? 'success' : 'danger' }}">
                                {{ $buku->stok }} eksemplar
                            </span>
                        </td>
                    </tr>
                </table>

                <p class="mt-3 mb-4">{{ $buku->deskripsi ?: 'Tidak ada deskripsi tambahan.' }}</p>

                @if (auth()->user()->isAdmin())
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.buku.edit', $buku) }}" class="btn btn-warning">Edit Buku</a>
                        <form action="{{ route('admin.buku.destroy', $buku) }}" method="POST"
                              onsubmit="return confirm('Hapus buku {{ $buku->judul }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection