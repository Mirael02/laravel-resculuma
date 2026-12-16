@extends('layouts.admin')

@section('title', 'Kategori Logistik')
@section('page-heading', 'Kategori Logistik')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col gap-1">
        <h1>Kategori Logistik</h1>
        <p class="text-sm text-slate-500">Kelola pengelompokan komoditas bantuan untuk seluruh Posko.</p>
    </div>
<div class="space-y-6">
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

        {{-- Form Tambah Kategori --}}
        <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
            <h2 class="text-base font-bold mb-4">Tambah Kategori Logistik Baru</h2>
            <form method="POST" action="{{ route('admin.kategori-logistik.store') }}"
                class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @csrf

                <div>
                    <label for="nama_kategori" class="block text-xs font-semibold text-slate-700 mb-1">Nama Kategori
                        *</label>
                    <input id="nama_kategori" type="text" name="nama_kategori" value="{{ old('nama_kategori') }}"
                        required placeholder="Contoh: Perlengkapan Bayi & Lansia"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
                </div>

                <div class="md:col-span-2">
                    <label for="deskripsi" class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi
                        Singkat</label>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input id="deskripsi" type="text" name="deskripsi" value="{{ old('deskripsi') }}"
                            placeholder="Keterangan cakupan barang dalam kategori ini..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
                        <button type="submit"
                            class="shrink-0 px-5 py-2 bg-orange-600 hover:bg-orange-700 text-white font-semibold text-sm rounded-lg transition">
                            + Simpan Kategori
                        </button>
                    </div>
                </div>
            </form>
        </div>

        {{-- Tabel Kategori --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div
                class="p-6 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <h2 class="text-base font-bold">Daftar Kategori Logistik ({{ $daftarKategori->total() }})</h2>

                <form method="GET" action="{{ route('admin.kategori-logistik.index') }}"
                    class="flex items-center gap-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama kategori..."
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-orange-500 focus:outline-none">
                    <button type="submit" class="px-3.5 py-1.5 bg-slate-800 text-white text-sm rounded-lg">
                        Cari
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <th class="py-3 px-4">Kategori & Slug</th>
                            <th class="py-3 px-4">Deskripsi</th>
                            <th class="py-3 px-4 text-center">Jumlah Item</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarKategori as $kategori)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3.5 px-4">
                                    <p class="font-semibold text-slate-800">{{ $kategori->nama_kategori }}</p>
                                    <p class="text-xs font-mono text-slate-400">{{ $kategori->slug }}</p>
                                </td>
                                <td class="py-3.5 px-4 text-slate-600">
                                    {{ $kategori->deskripsi ?: '—' }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                        {{ $kategori->logistik_items_count }} item
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right space-x-2">
                                    <details class="inline-block text-left">
                                        <summary
                                            class="cursor-pointer inline-flex px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-700 font-medium text-xs rounded-lg list-none">
                                            Edit
                                        </summary>
                                        <div
                                            class="mt-2 p-3 bg-white border border-slate-200 rounded-lg shadow-lg w-72 right-8 absolute z-10">
                                            <form method="POST"
                                                action="{{ route('admin.kategori-logistik.update', $kategori) }}"
                                                class="space-y-2.5">
                                                @csrf
                                                @method('PUT')
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700">Nama
                                                        Kategori</label>
                                                    <input type="text" name="nama_kategori"
                                                        value="{{ $kategori->nama_kategori }}" required
                                                        class="mt-1 w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                                                </div>
                                                <div>
                                                    <label
                                                        class="block text-xs font-semibold text-slate-700">Deskripsi</label>
                                                    <textarea name="deskripsi" rows="2"
                                                        class="mt-1 w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">{{ $kategori->deskripsi }}</textarea>
                                                </div>
                                                <button type="submit"
                                                    class="w-full py-1.5 bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold rounded">
                                                    Simpan Perubahan
                                                </button>
                                            </form>
                                        </div>
                                    </details>

                                    <form method="POST" action="{{ route('admin.kategori-logistik.destroy', $kategori) }}"
                                        onsubmit="return confirm('Hapus kategori {{ $kategori->nama_kategori }}?')"
                                        class="inline">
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
                                <td colspan="4" class="py-8 px-4 text-center text-slate-500">
                                    Belum ada kategori logistik yang terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($daftarKategori->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $daftarKategori->links() }}
                </div>
            @endif
        </div>
</div>
@endsection
