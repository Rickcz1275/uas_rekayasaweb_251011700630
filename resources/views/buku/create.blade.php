@extends('layouts.app')

@section('title', 'Tambah Buku')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">Tambah Buku Baru</div>
            <div class="card-body">
                <form action="{{ route('admin.buku.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="kode_buku" class="form-label">Kode Buku</label>
                            <input type="text" id="kode_buku" name="kode_buku" value="{{ old('kode_buku') }}"
                                   class="form-control @error('kode_buku') is-invalid @enderror" placeholder="Mis. BK-013" required>
                            @error('kode_buku') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="isbn" class="form-label">ISBN (opsional)</label>
                            <input type="text" id="isbn" name="isbn" value="{{ old('isbn') }}"
                                   class="form-control @error('isbn') is-invalid @enderror">
                            @error('isbn') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="judul" class="form-label">Judul Buku</label>
                        <input type="text" id="judul" name="judul" value="{{ old('judul') }}"
                               class="form-control @error('judul') is-invalid @enderror" required>
                        @error('judul') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="penulis" class="form-label">Penulis</label>
                        <input type="text" id="penulis" name="penulis" value="{{ old('penulis') }}"
                               class="form-control @error('penulis') is-invalid @enderror" required>
                        @error('penulis') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="kategori_id" class="form-label">Kategori</label>
                            <select id="kategori_id" name="kategori_id"
                                    class="form-select @error('kategori_id') is-invalid @enderror" required>
                                <option value="">-- Pilih Kategori --</option>
                                @foreach ($kategoriList as $kat)
                                    <option value="{{ $kat->id }}" @selected(old('kategori_id') == $kat->id)>
                                        {{ $kat->nama_kategori }}
                                    </option>
                                @endforeach
                            </select>
                            @error('kategori_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="penerbit_id" class="form-label">Penerbit</label>
                            <select id="penerbit_id" name="penerbit_id"
                                    class="form-select @error('penerbit_id') is-invalid @enderror" required>
                                <option value="">-- Pilih Penerbit --</option>
                                @foreach ($penerbitList as $pen)
                                    <option value="{{ $pen->id }}" @selected(old('penerbit_id') == $pen->id)>
                                        {{ $pen->nama_penerbit }}
                                    </option>
                                @endforeach
                            </select>
                            @error('penerbit_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="tahun_terbit" class="form-label">Tahun Terbit</label>
                            <input type="number" id="tahun_terbit" name="tahun_terbit"
                                   value="{{ old('tahun_terbit', date('Y')) }}"
                                   class="form-control @error('tahun_terbit') is-invalid @enderror" required>
                            @error('tahun_terbit') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="stok" class="form-label">Stok</label>
                            <input type="number" id="stok" name="stok" value="{{ old('stok', 1) }}" min="0"
                                   class="form-control @error('stok') is-invalid @enderror" required>
                            @error('stok') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="sampul" class="form-label">Sampul (JPG/PNG, maks. 2 MB)</label>
                            <input type="file" id="sampul" name="sampul" accept=".jpg,.jpeg,.png"
                                   class="form-control @error('sampul') is-invalid @enderror">
                            @error('sampul') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="deskripsi" class="form-label">Deskripsi (opsional)</label>
                        <textarea id="deskripsi" name="deskripsi" rows="3"
                                  class="form-control @error('deskripsi') is-invalid @enderror">{{ old('deskripsi') }}</textarea>
                        @error('deskripsi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Simpan Buku</button>
                        <a href="{{ route('admin.buku.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection