<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'RuangWarga') · RuangWarga</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="{{ route('reports.index') }}">
                <span class="brand-mark" aria-hidden="true">rw</span>
                <span>ruang<span class="brand-accent">warga</span></span>
            </a>
            <nav class="main-nav" aria-label="Navigasi utama">
                <a class="{{ request()->routeIs('reports.index', 'reports.show') ? 'active' : '' }}" href="{{ route('reports.index') }}">Jelajahi</a>
                @auth
                    <a class="{{ request()->routeIs('reports.mine') ? 'active' : '' }}" href="{{ route('reports.mine') }}">Laporan saya</a>
                    @if (auth()->user()->isAdmin())
                        <a class="{{ request()->routeIs('admin.*') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">Panel admin</a>
                    @endif
                @endauth
            </nav>
            <div class="topbar-actions">
                @auth
                    <a class="button button-primary button-small" href="{{ route('reports.create') }}">+ Buat laporan</a>
                    <span class="user-chip"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span class="user-name">{{ auth()->user()->name }}</span></span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="link-button" type="submit">Keluar</button>
                    </form>
                @else
                    <a class="button button-quiet button-small" href="{{ route('login') }}">Masuk</a>
                    <a class="button button-primary button-small" href="{{ route('register') }}">Daftar</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="page-shell">
        @if (session('status'))
            <div class="flash-message" role="status">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <span>RuangWarga <span class="muted">· Suara warga, perubahan nyata.</span></span>
            <span class="footer-note">Layanan publik yang terbuka dan kolaboratif</span>
        </div>
    </footer>
</body>
</html>
