<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Admin Posko') · RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="rl-shell rl-workspace">
    <aside class="rl-sidebar rl-sidebar-posko">
        <a href="{{ route('posko.dashboard') }}" class="rl-brand rl-sidebar-brand">
            <span class="rl-brand-mark">R</span><span>RescuLuma</span>
        </a>
        <p class="rl-sidebar-label">ADMIN POSKO</p>
        <nav class="rl-sidebar-nav" aria-label="Navigasi Admin Posko">
            <a href="{{ route('posko.dashboard') }}" @if(request()->routeIs('posko.dashboard')) aria-current="page" @endif>Ringkasan</a>
            @if(auth()->user()->id_posko)
                <a href="{{ route('posko.pengungsi.index') }}" @if(request()->routeIs('posko.pengungsi.*')) aria-current="page" @endif>Data pengungsi</a>
                <a href="{{ route('posko.stok.index') }}" @if(request()->routeIs('posko.stok.*')) aria-current="page" @endif>Stok logistik</a>
                <a href="{{ route('posko.request-logistik.index') }}" @if(request()->routeIs('posko.request-logistik.*')) aria-current="page" @endif>Permintaan logistik</a>
                <a href="{{ route('posko.export.rekapitulasi.excel') }}">Unduh rekapitulasi</a>
            @else
                <a href="{{ route('posko.pengajuan.create') }}" @if(request()->routeIs('posko.pengajuan.*')) aria-current="page" @endif>Pengajuan Posko</a>
            @endif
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
            <div><span class="rl-topbar-kicker">Panel operasional</span><strong>@yield('page-heading', 'Admin Posko')</strong></div>
            <div class="rl-user-menu">{{ auth()->user()->nama }}@if(auth()->user()->posko) · {{ auth()->user()->posko->nama_posko }}@endif</div>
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
