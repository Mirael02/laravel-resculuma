<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Autentikasi') · RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 px-4 py-8 text-slate-800">
    <main class="mx-auto flex min-h-[calc(100vh-4rem)] w-full max-w-md flex-col justify-center">
        <a href="{{ route('home') }}" class="mb-5 flex items-center justify-center gap-2 text-lg font-bold text-slate-800 no-underline">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-700 text-white">R</span>
            <span>RescuLuma</span>
        </a>
        @if (session('status'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
        @endif
        @yield('content')
        <p class="mt-5 text-center text-xs text-slate-500">Sistem Informasi Tanggap Darurat dan Logistik Lumajang</p>
    </main>
</body>
</html>
