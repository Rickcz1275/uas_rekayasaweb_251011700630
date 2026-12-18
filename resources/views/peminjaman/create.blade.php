@extends('layouts.app')

@section('title', 'Catat Peminjaman Baru')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-9">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">Form Peminjaman Buku</div>
            <div class="card-body">
                <div class="alert alert-info small">
                    <strong>Aturan Bisnis:</strong> Setiap anggota maksimal meminjam <strong>3 buku aktif</strong> secara bersamaan.
                    Stok buku berkurang otomatis dalam satu <code>DB::transaction</code>.
                </div>

                <form action="{{ route('admin.peminjaman.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="anggota_id" class="form-label">Anggota Peminjam</label>
                        <select id="anggota_id" name="anggota_id"
                                class="form-select @error('anggota_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Anggota Aktif --</option>
                            @foreach ($anggotaList as $agt)
                                @php $aktif = (int) $agt->detailPeminjaman->sum('jumlah'); @endphp
                                <option value="{{ $agt->id }}" @selected(old('anggota_id') == $agt->id)>
                                    {{ $agt->kode_anggota }} - {{ $agt->nama_lengkap }} (Aktif: {{ $aktif }}/3)
                                </option>
                            @endforeach
                        </select>
                        @error('anggota_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="tanggal_pinjam" class="form-label">Tanggal Pinjam</label>
                            <input type="date" id="tanggal_pinjam" name="tanggal_pinjam"
                                   value="{{ old('tanggal_pinjam', today()->toDateString()) }}"
                                   class="form-control @error('tanggal_pinjam') is-invalid @enderror" required>
                            @error('tanggal_pinjam') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="tanggal_jatuh_tempo" class="form-label">Tanggal Jatuh Tempo</label>
                            <input type="date" id="tanggal_jatuh_tempo" name="tanggal_jatuh_tempo"
                                   value="{{ old('tanggal_jatuh_tempo', today()->addDays(7)->toDateString()) }}"
                                   class="form-control @error('tanggal_jatuh_tempo') is-invalid @enderror" required>
                            @error('tanggal_jatuh_tempo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Pilih Buku (1–3 judul, stok tersedia)</label>
                        @error('buku_ids')
                            <div class="alert alert-danger py-2 small mb-2">{{ $message }}</div>
                        @enderror
                        @error('buku_ids.*')
                            <div class="alert alert-danger py-2 small mb-2">{{ $message }}</div>
                        @enderror

                        <div class="border rounded p-2 bg-light" style="max-height: 260px; overflow-y: auto;">
                            @forelse ($bukuList as $buku)
                                <div class="form-check py-1 px-4 border-bottom">
                                    <input class="form-check-input" type="checkbox" name="buku_ids[]"
                                           value="{{ $buku->id }}" id="buku_{{ $buku->id }}"
                                           @checked(is_array(old('buku_ids')) && in_array($buku->id, old('buku_ids')))>
                                    <label class="form-check-label d-flex justify-content-between w-100" for="buku_{{ $buku->id }}">
                                        <span>
                                            <strong>{{ $buku->judul }}</strong>
                                            <small class="text-muted">({{ $buku->kode_buku }} &bull; {{ $buku->kategori?->nama_kategori }})</small>
                                        </span>
                                        <span class="badge bg-success ms-2 align-self-center">Stok: {{ $buku->stok }}</span>
                                    </label>
                                </div>
                            @empty
                                <p class="text-muted small mb-0 p-2">Tidak ada buku dengan stok tersedia.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="catatan" class="form-label">Catatan (opsional)</label>
                        <textarea id="catatan" name="catatan" rows="2"
                                  class="form-control @error('catatan') is-invalid @enderror">{{ old('catatan') }}</textarea>
                        @error('catatan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Simpan Peminjaman</button>
                        <a href="{{ route('admin.peminjaman.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection