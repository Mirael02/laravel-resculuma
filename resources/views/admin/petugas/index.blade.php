<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Akun Petugas — RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 min-h-screen p-6 md:p-8 text-slate-800">
    <div class="max-w-6xl mx-auto space-y-6">

        {{-- Header --}}
        <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider bg-red-100 text-red-700 px-2.5 py-1 rounded">
                        Super Admin BPBD
                    </span>
                    <a href="{{ route('admin.dashboard') }}" class="text-xs text-slate-500 hover:text-orange-600">
                        &larr; Kembali ke Dashboard
                    </a>
                </div>
                <h1 class="text-xl font-bold mt-2">Manajemen Akun Petugas Posko</h1>
                <p class="text-sm text-slate-500">Tambah akun relawan/admin posko, atur penugasan posko, dan kelola status aktif akun.</p>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-sm rounded-lg transition">
                    Logout
                </button>
            </form>
        </div>

        {{-- Flash & Validation Alerts --}}
        @if (session('status'))
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Kartu Statistik Ringkas --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                <p class="text-xs text-slate-500">Total Admin Posko</p>
                <p class="text-2xl font-bold mt-1">{{ $statistik['total'] }}</p>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                <p class="text-xs text-slate-500">Akun Aktif</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $statistik['aktif'] }}</p>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                <p class="text-xs text-slate-500">Akun Nonaktif</p>
                <p class="text-2xl font-bold text-red-600 mt-1">{{ $statistik['nonaktif'] }}</p>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                <p class="text-xs text-slate-500">Belum Ditugaskan</p>
                <p class="text-2xl font-bold text-amber-600 mt-1">{{ $statistik['belum_ditugaskan'] }}</p>
            </div>
        </div>

        {{-- Form Tambah Akun Petugas --}}
        <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
            <h2 class="text-base font-bold mb-4">Tambah Akun Admin Posko Baru</h2>

            <form method="POST" action="{{ route('admin.petugas.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @csrf

                <div>
                    <label for="nama" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                    <input id="nama" type="text" name="nama" value="{{ old('nama') }}" required
                        placeholder="Contoh: Budi Santoso"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">Email Login *</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required
                        placeholder="petugas.posko@resculuma.id"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
                </div>

                <div>
                    <label for="nomor_telepon" class="block text-xs font-semibold text-slate-700 mb-1">No. WhatsApp / Telepon</label>
                    <input id="nomor_telepon" type="text" name="nomor_telepon" value="{{ old('nomor_telepon') }}"
                        placeholder="081234567890"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
                </div>

                <div>
                    <label for="id_posko" class="block text-xs font-semibold text-slate-700 mb-1">Penugasan Posko</label>
                    <select id="id_posko" name="id_posko"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white focus:border-orange-500 focus:outline-none">
                        <option value="">— Belum ditugaskan ke posko —</option>
                        @foreach ($daftarPosko as $posko)
                            <option value="{{ $posko->id }}" @selected(old('id_posko') == $posko->id)>
                                {{ $posko->nama_posko }} ({{ $posko->kecamatan }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Awal *</label>
                    <input id="password" type="password" name="password" required
                        placeholder="Minimal 8 karakter"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Kata Sandi *</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required
                        placeholder="Ulangi kata sandi"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
                </div>

                <div class="md:col-span-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2 border-t border-slate-100">
                    <label class="inline-flex items-center text-sm text-slate-600">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-orange-600 mr-2">
                        Langsung aktifkan akun setelah dibuat
                    </label>

                    <button type="submit"
                        class="px-5 py-2.5 bg-orange-600 hover:bg-orange-700 text-white font-semibold text-sm rounded-lg transition">
                        + Simpan Akun Petugas
                    </button>
                </div>
            </form>
        </div>

        {{-- Daftar Akun Petugas --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6 border-b border-slate-200 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <h2 class="text-base font-bold">Daftar Petugas Terdaftar</h2>

                <form method="GET" action="{{ route('admin.petugas.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari nama, email, telepon..."
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-orange-500 focus:outline-none">

                    <select name="status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                        <option value="">Semua Status</option>
                        <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                        <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                    </select>

                    <button type="submit" class="px-3.5 py-1.5 bg-slate-800 text-white text-sm rounded-lg">
                        Filter
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <th class="py-3 px-4">Petugas</th>
                            <th class="py-3 px-4">Penugasan Posko</th>
                            <th class="py-3 px-4">Status Akun</th>
                            <th class="py-3 px-4">Status Piket</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarPetugas as $petugas)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3.5 px-4">
                                    <p class="font-semibold text-slate-800">{{ $petugas->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $petugas->email }}</p>
                                    @if ($petugas->nomor_telepon)
                                        <p class="text-xs text-slate-400">{{ $petugas->nomor_telepon }}</p>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4">
                                    <form method="POST" action="{{ route('admin.petugas.penugasan', $petugas) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="id_posko"
                                            class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white focus:border-orange-500 focus:outline-none">
                                            <option value="">— Belum ditugaskan —</option>
                                            @foreach ($daftarPosko as $posko)
                                                <option value="{{ $posko->id }}" @selected($petugas->id_posko === $posko->id)>
                                                    {{ $posko->nama_posko }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <button type="submit"
                                            class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium text-xs rounded-lg transition">
                                            Simpan
                                        </button>
                                    </form>
                                </td>

                                <td class="py-3.5 px-4">
                                    @if ($petugas->is_active)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4">
                                    @if ($petugas->is_on_duty && $petugas->is_active && $petugas->id_posko)
                                        <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Sedang Piket</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">Tidak Piket</span>
                                    @endif
                                    @if ($petugas->is_active && $petugas->id_posko)
                                        <form method="POST" action="{{ route('admin.petugas.toggle-duty', $petugas) }}" class="mt-2">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-100">
                                                {{ $petugas->is_on_duty ? 'Akhiri Piket' : 'Mulai Piket' }}
                                            </button>
                                        </form>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 text-right">
                                    <form method="POST" action="{{ route('admin.petugas.toggle-status', $petugas) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        @if ($petugas->is_active)
                                            <button type="submit"
                                                class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 font-medium text-xs rounded-lg transition">
                                                Nonaktifkan
                                            </button>
                                        @else
                                            <button type="submit"
                                                class="px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-medium text-xs rounded-lg transition">
                                                Aktifkan
                                            </button>
                                        @endif
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 px-4 text-center text-slate-500">
                                    Belum ada data akun admin posko.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($daftarPetugas->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $daftarPetugas->links() }}
                </div>
            @endif
        </div>
    </div>
</body>
</html>