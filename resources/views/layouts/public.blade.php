<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'RescuLuma') · RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="rl-shell">
    <header class="rl-public-header">
        <div class="rl-container rl-public-header-inner">
            <a href="{{ route('home') }}" class="rl-brand" aria-label="RescuLuma - Beranda">
                <span class="rl-brand-mark">R</span>
                <span>RescuLuma</span>
            </a>
            <nav class="rl-nav" aria-label="Navigasi publik">
                <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Beranda</a>
                <a href="{{ route('audit-publik.index') }}" @if(request()->routeIs('audit-publik.*')) aria-current="page" @endif>Transparansi</a>
            </nav>
            <div class="rl-header-actions">
                <a class="rl-btn rl-btn-danger" href="{{ route('laporan-warga.create') }}">Lapor darurat</a>
                @auth
                    @if(auth()->user()->role === 'super_admin')
                        <a class="rl-btn rl-btn-secondary" href="{{ route('admin.dashboard') }}">Panel admin</a>
                    @elseif(auth()->user()->role === 'admin_posko')
                        <a class="rl-btn rl-btn-secondary" href="{{ route('posko.dashboard') }}">Panel Posko</a>
                    @endif
                @else
                    <a class="rl-btn rl-btn-quiet" href="{{ route('login') }}">Login Petugas</a>
                @endauth
            </div>
        </div>
    </header>
    <main class="rl-container rl-main">
        @if(session('status'))
            <div class="rl-alert rl-alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="rl-alert rl-alert-error" role="alert">{{ $errors->first() }}</div>
        @endif
        @yield('content')
    </main>
    <footer class="rl-footer">
        <div class="rl-container">RescuLuma · Informasi Posko dan tanggap darurat Lumajang</div>
    </footer>
    @stack('scripts')
</body>
</html>
