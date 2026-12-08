<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin Posko — RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="p-8 bg-slate-50">
    <div class="max-w-4xl mx-auto bg-white p-6 rounded-xl shadow-sm">
        <div class="flex justify-between items-center border-b pb-4">
            <div>
                <span
                    class="text-xs font-semibold uppercase tracking-wider bg-amber-100 text-amber-800 px-2.5 py-1 rounded">Admin
                    Posko</span>
                <h1 class="text-xl font-bold mt-2">{{ auth()->user()->nama }}</h1>
                <p class="text-sm text-slate-500">Unit:
                    {{ auth()->user()->posko?->nama_posko ?? 'Belum ditugaskan ke posko' }}
                </p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="px-4 py-2 bg-slate-800 text-white text-sm rounded-lg">Logout</button>
            </form>
        </div>
        <p class="mt-4 text-sm text-slate-600">Akses panel operasional posko berhasil diverifikasi.</p>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('posko.pengungsi.index') }}"
                class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition">
                Kelola Data Pengungsi
            </a>
            <a href="{{ route('posko.stok.index') }}"
                class="px-4 py-2.5 bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold rounded-lg transition">
                Kelola Inventaris & Transaksi Logistik
            </a>
        </div>
    </div>

</body>

</html>