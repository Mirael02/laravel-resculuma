<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Super Admin BPBD — RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="p-8 bg-slate-50">
    <div class="max-w-4xl mx-auto bg-white p-6 rounded-xl shadow-sm">
        <div class="flex justify-between items-center border-b pb-4">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider bg-red-100 text-red-700 px-2.5 py-1 rounded">Super Admin BPBD</span>
                <h1 class="text-xl font-bold mt-2">Halo, {{ auth()->user()->nama }}</h1>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="px-4 py-2 bg-slate-800 text-white text-sm rounded-lg">Logout</button>
            </form>
        </div>
        <p class="mt-4 text-sm text-slate-600">Akses panel pusat BPBD Lumajang berhasil diverifikasi.</p>
    </div>
</body>
</html>
