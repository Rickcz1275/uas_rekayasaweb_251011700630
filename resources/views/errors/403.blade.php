@extends('layouts.app')

@section('title', '403 Akses Ditolak')

@section('content')
<div class="row justify-content-center py-5">
    <div class="col-md-6 text-center">
        <div class="display-1 fw-bold text-danger">403</div>
        <h4 class="fw-bold mb-2">Akses Ditolak</h4>
        <p class="text-muted mb-4">
            {{ $exception->getMessage() ?: 'Anda tidak memiliki izin untuk mengakses halaman ini.' }}
        </p>
        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-primary">
            Kembali ke Dashboard
        </a>
    </div>
</div>
@endsection