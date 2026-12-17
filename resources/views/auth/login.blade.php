@extends('layouts.app')

@section('title', 'Login')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h4 class="fw-bold mb-1">Masuk ke PerpusKu</h4>
                <p class="text-muted small mb-4">Gunakan akun Admin (pustakawan) atau Anggota.</p>

                <form action="{{ route('login.attempt') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                               class="form-control @error('email') is-invalid @enderror" required autofocus>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password"
                               class="form-control @error('password') is-invalid @enderror" required>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember">
                        <label class="form-check-label small" for="remember">Ingat saya</label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Login</button>
                </form>

                <p class="text-center small mt-3 mb-0">
                    Belum punya akun anggota? <a href="{{ route('register') }}">Daftar di sini</a>
                </p>
            </div>
        </div>

        <div class="card border-0 bg-white shadow-sm mt-3">
            <div class="card-body small text-muted">
                <strong>Akun Uji (Seeder):</strong><br>
                Admin: <code>admin@perpusku.test</code> / <code>password123</code><br>
                Anggota: <code>anggota1@perpusku.test</code> / <code>password123</code>
            </div>
        </div>
    </div>
</div>
@endsection