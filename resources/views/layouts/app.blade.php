<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PerpusKu') - PerpusKu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ auth()->check() ? route('dashboard') : route('login') }}">
                PerpusKu
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
    @auth
        @if (auth()->user()->isAdmin())
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                   href="{{ route('admin.dashboard') }}">Dashboard</a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('admin.kategori.*') ? 'active' : '' }}"
                   href="{{ route('admin.kategori.index') }}">Kategori</a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('admin.buku.*') ? 'active' : '' }}"
                   href="{{ route('admin.buku.index') }}">Buku</a>
            </li>
            <li class="nav-item">
                 <a class="nav-link {{ request()->routeIs('admin.peminjaman.*') ? 'active' : '' }}"
                     href="{{ route('admin.peminjaman.index') }}">Peminjaman</a>
            </li>
        @else
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('anggota.dashboard') ? 'active' : '' }}"
                   href="{{ route('anggota.dashboard') }}">Dashboard</a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('anggota.katalog*') ? 'active' : '' }}"
                   href="{{ route('anggota.katalog') }}">Katalog Buku</a>
            </li>
        @endif
    @endauth
</ul>

                <div class="d-flex align-items-center gap-2">
                    @auth
                        <span class="badge bg-light text-primary text-uppercase">
                            {{ auth()->user()->role }}
                        </span>
                        <span class="text-white small me-2">{{ auth()->user()->name }}</span>
                       <form action="{{ route('logout') }}" method="POST" class="d-inline">
    @csrf
    <button type="submit" class="btn btn-outline-light btn-sm">Logout</button>
</form>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-outline-light btn-sm">Login</a>
                        <a href="{{ route('register') }}" class="btn btn-light btn-sm text-primary">Daftar</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <main class="container py-4">
        @include('partials.alerts')
        @yield('content')
    </main>

    <footer class="text-center text-muted small py-3">
        &copy; {{ date('Y') }} PerpusKu &mdash; Ricko Zahran Saputra (251011700630)
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>