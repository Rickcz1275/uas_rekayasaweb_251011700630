@extends('layouts.app')

@section('title', 'Katalog Buku')

@section('content')
<div class="mb-3">
    <h3 class="fw-bold mb-0">Katalog Buku PerpusKu</h3>
    <small class="text-muted">Cari dan lihat ketersediaan koleksi buku.</small>
</div>

<form method="GET" action="{{ route('anggota.katalog') }}" class="row g-2 mb-4">
    <div class="col-md-5">
        <input type="text" name="q" value="{{ $search }}" class="form-control"
               placeholder="Cari judul, penulis, atau kode buku...">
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
        <button type="submit" class="btn btn-primary">Cari</button>
        @if ($search !== '' || $kategoriId)
            <a href="{{ route('anggota.katalog') }}" class="btn btn-outline-secondary">Reset</a>
        @endif
    </div>
</form>

<div class="row g-3">
    @forelse ($buku as $item)
        <div class="col-sm-6 col-md-4 col-lg-3">
            <div class="card h-100 border-0 shadow-sm">
                @if ($item->sampul)
                    <img src="{{ asset('storage/' . $item->sampul) }}" alt="{{ $item->judul }}"
                         class="card-img-top" style="height: 200px; object-fit: cover;">
                @else
                    <div class="bg-secondary-subtle text-muted d-flex align-items-center justify-content-center"
                         style="height: 200px;">Tanpa Sampul</div>
                @endif
                <div class="card-body d-flex flex-column">
                    <span class="badge bg-info text-dark align-self-start mb-1">
                        {{ $item->kategori?->nama_kategori ?? '-' }}
                    </span>
                    <h6 class="fw-bold mb-1">{{ $item->judul }}</h6>
                    <small class="text-muted mb-2">{{ $item->penulis }}</small>
                    <div class="mt-auto d-flex justify-content-between align-items-center">
                        <span class="badge bg-{{ $item->stok > 0 ? 'success' : 'danger' }}">
                            Stok: {{ $item->stok }}
                        </span>
                        <a href="{{ route('anggota.katalog.show', $item) }}" class="btn btn-sm btn-outline-primary">
                            Detail
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="alert alert-light text-center text-muted">Tidak ada buku yang cocok.</div>
        </div>
    @endforelse
</div>

@if ($buku->hasPages())
    <div class="mt-4">{{ $buku->links() }}</div>
@endif
@endsection
