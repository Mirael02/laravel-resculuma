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

        @if (session('status'))
            <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        @if (auth()->user()->id_posko === null)
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-5">
                <h2 class="font-semibold text-amber-900">Akun belum terhubung dengan Posko</h2>
                <p class="mt-1 text-sm text-amber-800">Ajukan Posko baru atau tunggu pemeriksaan pengajuan Anda oleh Super Admin. Fitur operasional akan tersedia setelah pengajuan disetujui.</p>
                <a href="{{ route('posko.pengajuan.create') }}" class="mt-3 inline-flex rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">Ajukan Posko</a>
            </div>
        @endif

        @if (auth()->user()->id_posko !== null)
        <section class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-5">
            <h2 class="font-semibold">Status Operasional Posko</h2>
            <p class="mt-1 text-sm text-slate-600">Perbarui kondisi Posko agar dapat dipantau oleh BPBD.</p>
            <form method="POST" action="{{ route('posko.status-operasional', auth()->user()->id_posko) }}" class="mt-3 flex flex-wrap items-end gap-3">
                @csrf
                @method('PATCH')
                <div>
                    <label for="status_operasional" class="mb-1 block text-sm font-medium">Status</label>
                    <select id="status_operasional" name="status_operasional" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (['aktif' => 'Aktif', 'butuh_bantuan' => 'Butuh Bantuan', 'tidak_aktif' => 'Tidak Aktif'] as $value => $label)
                            <option value="{{ $value }}" @selected(auth()->user()->posko?->status_operasional === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">Simpan Status</button>
            </form>
        </section>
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
        @endif
    </div>

</body>

</html>