<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Jenis Barang Logistik — RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 min-h-screen p-6 md:p-8 text-slate-800">
    <div class="max-w-6xl mx-auto space-y-6">

        {{-- Header --}}
        <div
            class="bg-white p-6 rounded-xl shadow-sm border border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="text-xs font-semibold uppercase tracking-wider bg-red-100 text-red-700 px-2.5 py-1 rounded">
                        Super Admin BPBD
                    </span>
                    <a href="{{ route('admin.dashboard') }}" class="text-xs text-slate-500 hover:text-orange-600">
                        &larr; Dashboard
                    </a>
                    <span class="text-slate-300">|</span>
                    <a href="{{ route('admin.kategori-logistik.index') }}"
                        class="text-xs font-medium text-orange-600 hover:underline">
                        &larr; Kelola Kategori Logistik
                    </a>
                </div>
                <h1 class="text-xl font-bold mt-2">Kelola Jenis Barang Logistik</h1>
                <p class="text-sm text-slate-500">Standarisasi kode barang, satuan, kebutuhan per jiwa, dan target
                    kelompok rentan.</p>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-sm rounded-lg transition">
                    Logout
                </button>
            </form>
        </div>

        {{-- Alerts --}}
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

        {{-- Form Tambah Jenis Barang --}}
        <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
            <h2 class="text-base font-bold mb-4">Tambah Jenis Barang Logistik Baru</h2>
            <form method="POST" action="{{ route('admin.logistik-items.store') }}"
                class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @csrf

                <div>
                    <label for="id_kategori" class="block text-xs font-semibold text-slate-700 mb-1">Kategori *</label>
                    <select id="id_kategori" name="id_kategori" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white focus:border-orange-500 focus:outline-none">
                        <option value="">— Pilih Kategori —</option>
                        @foreach ($daftarKategori as $kategori)
                            <option value="{{ $kategori->id }}" @selected(old('id_kategori') == $kategori->id)>
                                {{ $kategori->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="kode_barang" class="block text-xs font-semibold text-slate-700 mb-1">Kode Barang
                        *</label>
                    <input id="kode_barang" type="text" name="kode_barang" value="{{ old('kode_barang') }}" required
                        placeholder="Contoh: LOG-BAYI-01"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase focus:border-orange-500 focus:outline-none">
                </div>

                <div>
                    <label for="nama_barang" class="block text-xs font-semibold text-slate-700 mb-1">Nama Barang
                        *</label>
                    <input id="nama_barang" type="text" name="nama_barang" value="{{ old('nama_barang') }}" required
                        placeholder="Contoh: Susu Formula Bayi 400g"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
                </div>

                <div>
                    <label for="satuan" class="block text-xs font-semibold text-slate-700 mb-1">Satuan *</label>
                    <input id="satuan" type="text" name="satuan" value="{{ old('satuan') }}" required
                        placeholder="Contoh: kotak, kg, dus, lembar"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
                </div>

                <div>
                    <label for="standar_kebutuhan_per_jiwa"
                        class="block text-xs font-semibold text-slate-700 mb-1">Standar Kebutuhan / Jiwa *</label>
                    <input id="standar_kebutuhan_per_jiwa" type="number" step="0.01" min="0.01"
                        name="standar_kebutuhan_per_jiwa" value="{{ old('standar_kebutuhan_per_jiwa', '1.00') }}"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
                </div>

                <div>
                    <label for="target_kelompok" class="block text-xs font-semibold text-slate-700 mb-1">Target Kelompok
                        Rentan *</label>
                    <select id="target_kelompok" name="target_kelompok" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white focus:border-orange-500 focus:outline-none">
                        @foreach ($targetKelompokOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('target_kelompok') === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3 flex justify-end pt-2 border-t border-slate-100">
                    <button type="submit"
                        class="px-5 py-2.5 bg-orange-600 hover:bg-orange-700 text-white font-semibold text-sm rounded-lg transition">
                        + Simpan Jenis Barang
                    </button>
                </div>
            </form>
        </div>

        {{-- Daftar Jenis Barang --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div
                class="p-6 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <h2 class="text-base font-bold">Daftar Jenis Barang Logistik ({{ $daftarItem->total() }})</h2>

                <form method="GET" action="{{ route('admin.logistik-items.index') }}"
                    class="flex flex-wrap items-center gap-2">
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari kode, nama, satuan..."
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-orange-500 focus:outline-none">

                    <select name="id_kategori" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                        <option value="">Semua Kategori</option>
                        @foreach ($daftarKategori as $kategori)
                            <option value="{{ $kategori->id }}" @selected(request('id_kategori') == $kategori->id)>
                                {{ $kategori->nama_kategori }}
                            </option>
                        @endforeach
                    </select>

                    <select name="target_kelompok"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                        <option value="">Semua Target Kelompok</option>
                        @foreach ($targetKelompokOptions as $value => $label)
                            <option value="{{ $value }}" @selected(request('target_kelompok') === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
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
                            <th class="py-3 px-4">Kode</th>
                            <th class="py-3 px-4">Nama Barang & Kategori</th>
                            <th class="py-3 px-4">Satuan</th>
                            <th class="py-3 px-4">Standar / Jiwa</th>
                            <th class="py-3 px-4">Target Kelompok</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarItem as $item)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3.5 px-4 font-mono text-xs font-semibold text-slate-700">
                                    {{ $item->kode_barang }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <p class="font-semibold text-slate-800">{{ $item->nama_barang }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->kategori?->nama_kategori }}</p>
                                </td>
                                <td class="py-3.5 px-4 text-slate-600">
                                    {{ $item->satuan }}
                                </td>
                                <td class="py-3.5 px-4 font-medium text-slate-700">
                                    {{ number_format((float) $item->standar_kebutuhan_per_jiwa, 2) }} {{ $item->satuan }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-orange-100 text-orange-700">
                                        {{ $targetKelompokOptions[$item->target_kelompok] ?? $item->target_kelompok }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right space-x-2">
                                    <details class="inline-block text-left">
                                        <summary
                                            class="cursor-pointer inline-flex px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-700 font-medium text-xs rounded-lg list-none">
                                            Edit
                                        </summary>
                                        <div
                                            class="mt-2 p-4 bg-white border border-slate-200 rounded-lg shadow-lg w-80 right-8 absolute z-10">
                                            <form method="POST" action="{{ route('admin.logistik-items.update', $item) }}"
                                                class="space-y-2.5">
                                                @csrf
                                                @method('PUT')
                                                <div>
                                                    <label
                                                        class="block text-xs font-semibold text-slate-700">Kategori</label>
                                                    <select name="id_kategori" required
                                                        class="mt-1 w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                        @foreach ($daftarKategori as $kategori)
                                                            <option value="{{ $kategori->id }}"
                                                                @selected($item->id_kategori === $kategori->id)>
                                                                {{ $kategori->nama_kategori }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="grid grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700">Kode
                                                            Barang</label>
                                                        <input type="text" name="kode_barang"
                                                            value="{{ $item->kode_barang }}" required
                                                            class="mt-1 w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs uppercase">
                                                    </div>
                                                    <div>
                                                        <label
                                                            class="block text-xs font-semibold text-slate-700">Satuan</label>
                                                        <input type="text" name="satuan" value="{{ $item->satuan }}"
                                                            required
                                                            class="mt-1 w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700">Nama
                                                        Barang</label>
                                                    <input type="text" name="nama_barang" value="{{ $item->nama_barang }}"
                                                        required
                                                        class="mt-1 w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                                                </div>
                                                <div class="grid grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700">Standar /
                                                            Jiwa</label>
                                                        <input type="number" step="0.01" min="0.01"
                                                            name="standar_kebutuhan_per_jiwa"
                                                            value="{{ $item->standar_kebutuhan_per_jiwa }}" required
                                                            class="mt-1 w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700">Target
                                                            Kelompok</label>
                                                        <select name="target_kelompok" required
                                                            class="mt-1 w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                            @foreach ($targetKelompokOptions as $value => $label)
                                                                <option value="{{ $value }}"
                                                                    @selected($item->target_kelompok === $value)>
                                                                    {{ $label }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                                <button type="submit"
                                                    class="w-full py-1.5 bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold rounded">
                                                    Simpan Perubahan
                                                </button>
                                            </form>
                                        </div>
                                    </details>

                                    <form method="POST" action="{{ route('admin.logistik-items.destroy', $item) }}"
                                        onsubmit="return confirm('Hapus barang {{ $item->nama_barang }}?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 font-medium text-xs rounded-lg transition">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 px-4 text-center text-slate-500">
                                    Belum ada jenis barang logistik yang terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($daftarItem->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $daftarItem->links() }}
                </div>
            @endif
        </div>
    </div>
</body>

</html>