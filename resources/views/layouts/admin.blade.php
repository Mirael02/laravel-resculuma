<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Super Admin') · RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="rl-shell rl-workspace">
    <aside class="rl-sidebar">
        <a href="{{ route('admin.dashboard') }}" class="rl-brand rl-sidebar-brand">
            <span class="rl-brand-mark">R</span><span>RescuLuma</span>
        </a>
        <p class="rl-sidebar-label">SUPER ADMIN BPBD</p>
        <nav class="rl-sidebar-nav" aria-label="Navigasi Super Admin">
            <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>Ringkasan</a>
            <a href="{{ route('admin.laporan-warga.index') }}" @if(request()->routeIs('admin.laporan-warga.*')) aria-current="page" @endif>Laporan warga</a>
            <a href="{{ route('admin.posko.index') }}" @if(request()->routeIs('admin.posko.*')) aria-current="page" @endif>Manajemen Posko</a>
            <a href="{{ route('admin.petugas.index') }}" @if(request()->routeIs('admin.petugas.*')) aria-current="page" @endif>Petugas</a>
            <a href="{{ route('admin.request-logistik.index') }}" @if(request()->routeIs('admin.request-logistik.*')) aria-current="page" @endif>Permintaan logistik</a>
            <a href="{{ route('admin.redistribusi-logistik.index') }}" @if(request()->routeIs('admin.redistribusi-logistik.*')) aria-current="page" @endif>Redistribusi logistik</a>
            <a href="{{ route('admin.kategori-logistik.index') }}" @if(request()->routeIs('admin.kategori-logistik.*')) aria-current="page" @endif>Kategori logistik</a>
            <a href="{{ route('admin.logistik-items.index') }}" @if(request()->routeIs('admin.logistik-items.*')) aria-current="page" @endif>Jenis barang</a>
        </nav>
        <div class="rl-sidebar-bottom">
            <a href="{{ route('home') }}">Lihat halaman publik</a>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button type="submit" class="rl-sidebar-logout">Keluar</button>
            </form>
        </div>
    </aside>
    <div class="rl-workspace-main">
        <header class="rl-topbar">
            <div><span class="rl-topbar-kicker">Panel pengelolaan</span><strong>@yield('page-heading', 'Super Admin BPBD')</strong></div>
            <div class="rl-user-menu">{{ auth()->user()->nama }}</div>
        </header>
        <main class="rl-content">
            @if(session('status'))<div class="rl-alert rl-alert-success" role="status">{{ session('status') }}</div>@endif
            @if($errors->any())<div class="rl-alert rl-alert-error" role="alert">{{ $errors->first() }}</div>@endif
            @yield('content')
        </main>
    </div>
    @stack('scripts')
</body>
</html>
