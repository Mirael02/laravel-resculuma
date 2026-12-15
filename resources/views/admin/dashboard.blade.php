<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Super Admin BPBD — RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-50 p-4 md:p-8">
    <main class="mx-auto max-w-7xl space-y-6">
        <section class="rounded-xl bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b pb-4">
                <div>
                    <span class="rounded bg-red-100 px-2.5 py-1 text-xs font-semibold uppercase tracking-wider text-red-700">Super Admin BPBD</span>
                    <h1 class="mt-2 text-xl font-bold">Halo, {{ auth()->user()->nama }}</h1>
                    <p class="mt-1 text-sm text-slate-600">Ringkasan statistik seluruh Posko RescuLuma.</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm text-white">Logout</button>
                </form>
            </div>

            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('admin.laporan-warga.index') }}" class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white">Verifikasi Laporan Warga</a>
                <a href="{{ route('admin.posko.index') }}" class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white">Verifikasi & Manajemen Posko</a>
                <a href="{{ route('admin.petugas.index') }}" class="rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white">Kelola Akun Petugas Posko</a>
                <a href="{{ route('admin.kategori-logistik.index') }}" class="rounded-lg bg-slate-800 px-4 py-2.5 text-sm font-semibold text-white">Kelola Kategori Logistik</a>
                <a href="{{ route('admin.logistik-items.index') }}" class="rounded-lg bg-slate-800 px-4 py-2.5 text-sm font-semibold text-white">Kelola Jenis Barang Logistik</a>
                <a href="{{ route('admin.request-logistik.index') }}" class="rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white">Permintaan & Redistribusi Logistik</a>
            </div>
        </section>

        <section>
            <h2 class="mb-3 text-lg font-bold text-slate-800">Ringkasan Keseluruhan</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <article class="rounded-xl bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Total Posko</p>
                    <p class="mt-1 text-2xl font-bold">{{ number_format($statistik['total_posko']) }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ number_format($statistik['posko_aktif']) }} Posko aktif</p>
                </article>
                <article class="rounded-xl bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Pengungsi Terdaftar</p>
                    <p class="mt-1 text-2xl font-bold">{{ number_format($statistik['total_pengungsi']) }}</p>
                </article>
                <article class="rounded-xl bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Total Unit Stok</p>
                    <p class="mt-1 text-2xl font-bold">{{ number_format($statistik['total_unit_stok']) }}</p>
                </article>
                <article class="rounded-xl bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Stok Kritis</p>
                    <p class="mt-1 text-2xl font-bold text-red-700">{{ number_format($statistik['jumlah_stok_kritis']) }}</p>
                    <p class="mt-1 text-xs text-slate-500">Catatan stok per barang dan Posko</p>
                </article>
            </div>
        </section>

        <section class="rounded-xl bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-800">Kelompok Rentan</h2>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Balita</p>
                    <p class="text-xl font-bold">{{ number_format($statistik['total_balita']) }}</p>
                </div>
                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Lansia</p>
                    <p class="text-xl font-bold">{{ number_format($statistik['total_lansia']) }}</p>
                </div>
                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Ibu Hamil</p>
                    <p class="text-xl font-bold">{{ number_format($statistik['total_ibu_hamil']) }}</p>
                </div>
            </div>
        </section>

        <section class="rounded-xl bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-slate-800">Statistik per Posko</h2>
                <p class="text-xs text-slate-500">Pengungsi dihitung dengan status Terdaftar.</p>
            </div>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-3">Posko</th>
                            <th class="px-3 py-3">Kecamatan</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-3 py-3 text-right">Pengungsi</th>
                            <th class="px-3 py-3 text-right">Balita</th>
                            <th class="px-3 py-3 text-right">Lansia</th>
                            <th class="px-3 py-3 text-right">Ibu Hamil</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarPosko as $posko)
                            <tr>
                                <td class="px-3 py-3">
                                    <p class="font-semibold text-slate-800">{{ $posko->nama_posko }}</p>
                                    <p class="text-xs text-slate-500">{{ $posko->kode_posko }}</p>
                                </td>
                                <td class="px-3 py-3">{{ $posko->kecamatan }}</td>
                                <td class="px-3 py-3">{{ ucfirst(str_replace('_', ' ', $posko->status_operasional)) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($posko->total_pengungsi) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($posko->total_balita) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($posko->total_lansia) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($posko->total_ibu_hamil) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-3 py-6 text-center text-slate-500">Belum ada data Posko.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-xl bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-800">Kondisi Stok Seluruh Posko</h2>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Aman</p>
                    <p class="text-xl font-bold">{{ number_format($statistik['jumlah_stok_aman']) }}</p>
                </div>
                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Menipis</p>
                    <p class="text-xl font-bold">{{ number_format($statistik['jumlah_stok_menipis']) }}</p>
                </div>
                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Kritis</p>
                    <p class="text-xl font-bold text-red-700">{{ number_format($statistik['jumlah_stok_kritis']) }}</p>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
