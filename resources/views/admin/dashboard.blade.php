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
                <span
                    class="text-xs font-semibold uppercase tracking-wider bg-red-100 text-red-700 px-2.5 py-1 rounded">Super
                    Admin BPBD</span>
                <h1 class="text-xl font-bold mt-2">Halo, {{ auth()->user()->nama }}</h1>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="px-4 py-2 bg-slate-800 text-white text-sm rounded-lg">Logout</button>
            </form>
        </div>
        <p class="mt-4 text-sm text-slate-600">Akses panel pusat BPBD Lumajang berhasil diverifikasi.</p>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('admin.laporan-warga.index') }}" class="px-4 py-2.5 bg-red-600 hover:bg-red-700 text-white text-sm font-semibold rounded-lg transition">Verifikasi Laporan Warga</a>
            <a href="{{ route('admin.posko.index') }}"
                class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg transition">
                Verifikasi & Manajemen Posko
            </a>
            <a href="{{ route('admin.petugas.index') }}"
                class="px-4 py-2.5 bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold rounded-lg transition">
                Kelola Akun Petugas Posko
            </a>
            <a href="{{ route('admin.kategori-logistik.index') }}"
                class="px-4 py-2.5 bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold rounded-lg transition">
                Kelola Kategori Logistik
            </a>
            <a href="{{ route('admin.logistik-items.index') }}"
                class="px-4 py-2.5 bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold rounded-lg transition">
                Kelola Jenis Barang Logistik
            </a>
        </div>
    </div>
</body>

</html>