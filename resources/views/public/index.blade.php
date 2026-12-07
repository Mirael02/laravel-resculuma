<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Portal Publik — RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="p-8 bg-slate-50">
    <div class="max-w-4xl mx-auto bg-white p-6 rounded-xl shadow-sm flex justify-between items-center">
        <div>
            <h1 class="text-xl font-bold">Portal Publik RescuLuma</h1>
            <p class="text-sm text-slate-600 mt-1">
                @auth
                    Masuk sebagai: <strong>{{ auth()->user()->nama }}</strong> ({{ auth()->user()->role }})
                @else
                    Akses publik terbuka — Peta Sebaran Posko & Transparansi Logistik.
                @endauth
            </p>
        </div>
        <div>
            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-slate-800 text-white text-sm rounded-lg">Logout</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="px-4 py-2 bg-orange-600 text-white text-sm rounded-lg">Login Petugas</a>
            @endauth
        </div>
    </div>
</body>
</html>
