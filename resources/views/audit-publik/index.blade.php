<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Open Audit Trail Logistik — RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 p-4 text-slate-800 md:p-8">
<div class="mx-auto max-w-7xl space-y-6">
    <header class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <a href="{{ route('home') }}" class="text-sm text-slate-500 hover:text-orange-600">&larr; Beranda</a>
        <h1 class="mt-3 text-2xl font-bold">Open Audit Trail Logistik</h1>
        <p class="mt-1 text-sm text-slate-600">Riwayat barang masuk dan keluar yang ditandai untuk dipublikasikan oleh Posko.</p>
    </header>

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl border bg-white p-5"><p class="text-sm text-slate-500">Total transaksi</p><p class="mt-1 text-2xl font-bold">{{ number_format($ringkasan['transaksi']) }}</p></div>
        <div class="rounded-xl border bg-white p-5"><p class="text-sm text-slate-500">Jumlah barang masuk</p><p class="mt-1 text-2xl font-bold text-emerald-700">{{ number_format($ringkasan['masuk']) }}</p></div>
        <div class="rounded-xl border bg-white p-5"><p class="text-sm text-slate-500">Jumlah barang keluar</p><p class="mt-1 text-2xl font-bold text-amber-700">{{ number_format($ringkasan['keluar']) }}</p></div>
    </section>

    <form method="GET" action="{{ route('audit-publik.index') }}" class="grid grid-cols-1 gap-3 rounded-xl border bg-white p-5 md:grid-cols-6">
        <select name="posko" class="rounded-lg border-slate-300 text-sm md:col-span-2">
            <option value="">Semua Posko</option>
            @foreach ($daftarPosko as $posko)
                <option value="{{ $posko->id }}" @selected(($filters['posko'] ?? '') == $posko->id)>{{ $posko->nama_posko }}</option>
            @endforeach
        </select>
        <select name="jenis" class="rounded-lg border-slate-300 text-sm">
            <option value="">Semua transaksi</option>
            <option value="masuk" @selected(($filters['jenis'] ?? '') === 'masuk')>Barang masuk</option>
            <option value="keluar" @selected(($filters['jenis'] ?? '') === 'keluar')>Barang keluar</option>
        </select>
        <input type="date" name="tanggal_mulai" value="{{ $filters['tanggal_mulai'] ?? '' }}" class="rounded-lg border-slate-300 text-sm" aria-label="Tanggal mulai">
        <input type="date" name="tanggal_akhir" value="{{ $filters['tanggal_akhir'] ?? '' }}" class="rounded-lg border-slate-300 text-sm" aria-label="Tanggal akhir">
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari barang..." class="rounded-lg border-slate-300 text-sm">
        <div class="flex gap-2 md:col-span-6">
            <button class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white">Terapkan filter</button>
            <a href="{{ route('audit-publik.index') }}" class="rounded-lg border px-4 py-2 text-sm">Reset</a>
        </div>
    </form>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b p-5"><h2 class="font-bold">Riwayat transaksi publik</h2><p class="mt-1 text-xs text-slate-500">Data pribadi, catatan internal, identitas pencatat, dan foto bukti tidak ditampilkan.</p></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr><th class="px-4 py-3">Kode transaksi</th><th class="px-4 py-3">Posko</th><th class="px-4 py-3">Barang</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Jumlah</th><th class="px-4 py-3">Tanggal</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($transaksi as $trx)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs">{{ $trx->kode_transaksi }}</td>
                            <td class="px-4 py-3">{{ $trx->posko?->nama_posko }}</td>
                            <td class="px-4 py-3">{{ $trx->item?->nama_barang }} <span class="text-xs text-slate-500">({{ $trx->item?->kode_barang }})</span></td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-1 text-xs font-semibold {{ $trx->jenis_transaksi === 'masuk' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">{{ $trx->jenis_transaksi === 'masuk' ? 'Barang masuk' : 'Barang keluar' }}</span></td>
                            <td class="px-4 py-3 font-semibold">{{ number_format($trx->jumlah) }} {{ $trx->item?->satuan }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $trx->tanggal_transaksi?->format('d-m-Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">Belum ada transaksi yang dipublikasikan untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t p-4">{{ $transaksi->links() }}</div>
    </section>
</div>
</body>
</html>
