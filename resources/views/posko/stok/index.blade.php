<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventaris & Transaksi Logistik Posko — RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 min-h-screen p-6 md:p-8 text-slate-800">
    <div class="max-w-7xl mx-auto space-y-6">

        {{-- Header --}}
        <div
            class="bg-white p-6 rounded-xl shadow-sm border border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span
                        class="text-xs font-semibold uppercase tracking-wider bg-blue-100 text-blue-700 px-2.5 py-1 rounded">
                        Admin Posko
                    </span>
                    <a href="{{ route('posko.dashboard') }}" class="text-xs text-slate-500 hover:text-orange-600">
                        &larr; Dashboard Posko
                    </a>
                </div>
                <h1 class="text-xl font-bold mt-2">Inventaris & Arus Transaksi Logistik Posko</h1>
                <p class="text-sm text-slate-500">
                    {{ auth()->user()->posko?->nama_posko ?? 'Posko Belum Ditugaskan' }} — Pencatatan barang masuk,
                    distribusi keluar, dan monitoring rasio kebutuhan pengungsi.
                </p>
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


        <form method="GET" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Tanggal mulai</label>
                <input type="date" name="tanggal_mulai" class="rounded-lg border-slate-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Tanggal akhir</label>
                <input type="date" name="tanggal_akhir" class="rounded-lg border-slate-300 text-sm">
            </div>
            <button type="submit" formaction="{{ route('posko.export.rekapitulasi.excel') }}"
                class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Unduh Excel</button>
            <button type="submit" formaction="{{ route('posko.export.rekapitulasi.pdf') }}"
                class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white">Unduh PDF</button>
            <p class="w-full text-xs text-slate-500">Rekap mencakup persediaan saat ini, transaksi pada periode terpilih, dan ringkasan pengungsi tanpa identitas pribadi.</p>
        </form>

        {{-- Ringkasan Pengungsi Aktif (Acuan Kalkulasi Rasio Stok) --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                <p class="text-xs text-slate-500 font-medium">Total Pengungsi Aktif</p>
                <p class="text-2xl font-bold text-slate-800 mt-1">{{ $rekapPengungsi['total'] }} <span
                        class="text-xs font-normal text-slate-400">jiwa</span></p>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                <p class="text-xs text-slate-500 font-medium">Kelompok Balita</p>
                <p class="text-2xl font-bold text-orange-600 mt-1">{{ $rekapPengungsi['balita'] }} <span
                        class="text-xs font-normal text-slate-400">jiwa</span></p>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                <p class="text-xs text-slate-500 font-medium">Kelompok Ibu Hamil</p>
                <p class="text-2xl font-bold text-pink-600 mt-1">{{ $rekapPengungsi['ibu_hamil'] }} <span
                        class="text-xs font-normal text-slate-400">jiwa</span></p>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                <p class="text-xs text-slate-500 font-medium">Kelompok Lansia</p>
                <p class="text-2xl font-bold text-indigo-600 mt-1">{{ $rekapPengungsi['lansia'] }} <span
                        class="text-xs font-normal text-slate-400">jiwa</span></p>
            </div>
        </div>

        {{-- Form Transaksi Masuk (Inbound) & Keluar (Outbound) --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            {{-- Form Barang Masuk (Inbound) --}}
            <div class="bg-white p-6 rounded-xl shadow-sm border border-emerald-200">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <span
                            class="text-xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded">Inbound
                            (+)</span>
                        <h2 class="text-base font-bold mt-1">Catat Barang Masuk</h2>
                    </div>
                </div>

                <form method="POST" action="{{ route('posko.stok.inbound') }}" enctype="multipart/form-data"
                    class="space-y-3.5">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Barang Logistik *</label>
                        <select name="id_item_logistik" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="">— Pilih Komoditas —</option>
                            @foreach ($daftarItem as $item)
                                <option value="{{ $item->id }}">
                                    [{{ $item->kode_barang }}] {{ $item->nama_barang }} ({{ $item->satuan }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Masuk *</label>
                            <input type="number" name="jumlah" min="1" required placeholder="Contoh: 25"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Ambang Kritis Minimum</label>
                            <input type="number" name="ambang_batas_kritis" min="1" placeholder="Opsional (default: 10)"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Sumber Bantuan *</label>
                            <input type="text" name="sumber_atau_tujuan" required placeholder="Drop BPBD / Nama Donatur"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal & Waktu *</label>
                            <input type="datetime-local" name="tanggal_transaksi"
                                value="{{ now()->format('Y-m-d\TH:i') }}" required
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan</label>
                        <input type="text" name="keterangan" placeholder="Catatan kondisi barang atau pengiriman..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                        <div class="text-xs">
                            <label class="block font-semibold text-slate-700 mb-1">Bukti Foto (Opsional, maks
                                2MB)</label>
                            <input type="file" name="bukti_foto" accept="image/*" class="text-xs text-slate-500">
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                            <input type="checkbox" name="is_public_audit" value="1" checked
                                class="rounded border-slate-300 text-emerald-600">
                            Tampilkan di Audit Publik
                        </label>
                    </div>

                    <button type="submit"
                        class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm rounded-lg transition">
                        + Simpan Transaksi Barang Masuk
                    </button>
                </form>
            </div>

            {{-- Form Distribusi / Barang Keluar (Outbound) --}}
            <div class="bg-white p-6 rounded-xl shadow-sm border border-amber-200">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <span
                            class="text-xs font-bold uppercase tracking-wider text-amber-800 bg-amber-100 px-2 py-0.5 rounded">Outbound
                            (-)</span>
                        <h2 class="text-base font-bold mt-1">Catat Distribusi / Barang Keluar</h2>
                    </div>
                </div>

                <form method="POST" action="{{ route('posko.stok.outbound') }}" enctype="multipart/form-data"
                    class="space-y-3.5">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Barang dari Stok Posko
                            *</label>
                        <select name="id_item_logistik" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="">— Pilih Barang Tersedia —</option>
                            @foreach ($daftarStok as $stok)
                                <option value="{{ $stok->id_item_logistik }}">
                                    [{{ $stok->item?->kode_barang }}] {{ $stok->item?->nama_barang }} — Sisa:
                                    {{ $stok->jumlah_tersedia }} {{ $stok->item?->satuan }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Keluar *</label>
                            <input type="number" name="jumlah" min="1" required
                                placeholder="Tidak boleh melebihi sisa stok"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal & Waktu *</label>
                            <input type="datetime-local" name="tanggal_transaksi"
                                value="{{ now()->format('Y-m-d\TH:i') }}" required
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tujuan Distribusi *</label>
                        <input type="text" name="sumber_atau_tujuan" required
                            placeholder="Dapur Umum / Keluarga Pengungsi Tenda B"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan Penyaluran</label>
                        <input type="text" name="keterangan" placeholder="Detail penerima manfaat atau keperluan..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                        <div class="text-xs">
                            <label class="block font-semibold text-slate-700 mb-1">Bukti Foto Penyaluran
                                (Opsional)</label>
                            <input type="file" name="bukti_foto" accept="image/*" class="text-xs text-slate-500">
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                            <input type="checkbox" name="is_public_audit" value="1" checked
                                class="rounded border-slate-300 text-amber-600">
                            Tampilkan di Audit Publik
                        </label>
                    </div>

                    <button type="submit"
                        class="w-full py-2.5 bg-amber-600 hover:bg-amber-700 text-white font-semibold text-sm rounded-lg transition">
                        &minus; Simpan Distribusi Keluar
                    </button>
                </form>
            </div>
        </div>

        {{-- Tabel Status Stok Posko Real-Time --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6 border-b border-slate-200">
                <h2 class="text-base font-bold">Status Stok Logistik Posko ({{ $daftarStok->count() }} Item)
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Status otomatis dikalkulasi dari perbandingan stok tersedia
                    terhadap kebutuhan kelompok sasaran dan ambang batas kritis.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <th class="py-3 px-4">Barang Logistik</th>
                            <th class="py-3 px-4">Stok Tersedia</th>
                            <th class="py-3 px-4">Rasio Kebutuhan Pengungsi</th>
                            <th class="py-3 px-4">Batas Kritis Efektif</th>
                            <th class="py-3 px-4">Status Stok</th>
                            <th class="py-3 px-4 text-right">Atur Ambang Kritis</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarStok as $stok)
                            @php
                                $badgeClass = match ($stok->status_stok) {
                                    'kritis' => 'bg-red-100 text-red-700 border-red-200',
                                    'menipis' => 'bg-amber-100 text-amber-800 border-amber-200',
                                    default => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3.5 px-4">
                                    <p class="font-semibold text-slate-800">
                                        <span
                                            class="font-mono text-xs text-slate-500">[{{ $stok->item?->kode_barang }}]</span>
                                        {{ $stok->item?->nama_barang }}
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        Kategori: {{ $stok->item?->kategori?->nama_kategori }} &bull;
                                        <span class="font-medium uppercase">{{ $stok->item?->target_kelompok }}</span>
                                    </p>
                                </td>
                                <td class="py-3.5 px-4 font-bold text-slate-800">
                                    {{ number_format($stok->jumlah_tersedia) }} {{ $stok->item?->satuan }}
                                </td>
                                <td class="py-3.5 px-4 text-xs text-slate-600">
                                    @if ($stok->kalkulasi)
                                        <p>{{ $stok->kalkulasi['jumlah_pengungsi_sasaran'] }} jiwa &times;
                                            {{ $stok->item?->standar_kebutuhan_per_jiwa }} = <span
                                                class="font-semibold">{{ $stok->kalkulasi['kebutuhan_rasio'] }}
                                                {{ $stok->item?->satuan }}</span>
                                        </p>
                                        @if ($stok->kalkulasi['rasio_kecukupan'] !== null)
                                            <p class="text-slate-400">Kecukupan: {{ $stok->kalkulasi['rasio_kecukupan'] }}&times;
                                                batas kritis</p>
                                        @endif
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-xs text-slate-700">
                                    <span
                                        class="font-semibold">{{ $stok->kalkulasi['batas_kritis_efektif'] ?? $stok->ambang_batas_kritis }}</span>
                                    {{ $stok->item?->satuan }}
                                    <span class="block text-slate-400">(Min. manual:
                                        {{ $stok->ambang_batas_kritis }})</span>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold uppercase border {{ $badgeClass }}">
                                        {{ $stok->status_stok }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <form method="POST" action="{{ route('posko.stok.update', $stok) }}"
                                        class="inline-flex items-center gap-1.5">
                                        @csrf
                                        @method('PUT')
                                        <input type="number" name="ambang_batas_kritis" min="1"
                                            value="{{ $stok->ambang_batas_kritis }}"
                                            class="w-20 rounded border border-slate-300 px-2 py-1 text-xs text-right">
                                        <button type="submit"
                                            class="px-2.5 py-1 bg-slate-800 hover:bg-slate-900 text-white text-xs rounded">
                                            Simpan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 px-4 text-center text-slate-500">
                                    Belum ada stok barang di posko ini. Catat barang masuk pertama melalui form di atas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Riwayat Transaksi Masuk & Keluar --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6 border-b border-slate-200">
                <h2 class="text-base font-bold">Riwayat Transaksi Logistik Posko</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <th class="py-3 px-4">Waktu & Kode</th>
                            <th class="py-3 px-4">Jenis</th>
                            <th class="py-3 px-4">Barang & Jumlah</th>
                            <th class="py-3 px-4">Sumber / Tujuan</th>
                            <th class="py-3 px-4">Petugas & Bukti</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($riwayatTransaksi as $trx)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-4">
                                    <p class="font-mono text-xs font-semibold text-slate-700">{{ $trx->kode_transaksi }}</p>
                                    <p class="text-xs text-slate-500">{{ $trx->tanggal_transaksi?->format('d M Y H:i') }}
                                    </p>
                                </td>
                                <td class="py-3 px-4">
                                    @if ($trx->jenis_transaksi === 'masuk')
                                        <span
                                            class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Masuk
                                            (+)</span>
                                    @else
                                        <span
                                            class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">Keluar
                                            (&minus;)</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <p class="font-semibold text-slate-800">{{ $trx->item?->nama_barang }}</p>
                                    <p
                                        class="text-xs font-bold {{ $trx->jenis_transaksi === 'masuk' ? 'text-emerald-700' : 'text-amber-700' }}">
                                        {{ $trx->jenis_transaksi === 'masuk' ? '+' : '-' }}{{ number_format($trx->jumlah) }}
                                        {{ $trx->item?->satuan }}
                                    </p>
                                </td>
                                <td class="py-3 px-4">
                                    <p class="text-slate-700">{{ $trx->sumber_atau_tujuan }}</p>
                                    @if ($trx->keterangan)
                                        <p class="text-xs text-slate-500">{{ $trx->keterangan }}</p>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-xs text-slate-600">
                                    <p>{{ $trx->pencatat?->nama ?? '-' }}</p>
                                    @if ($trx->bukti_foto)
                                        <a href="{{ \Illuminate\Support\Facades\Storage::url($trx->bukti_foto) }}"
                                            target="_blank" class="text-orange-600 hover:underline font-medium">
                                            Lihat Bukti Foto &rarr;
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 px-4 text-center text-slate-500">
                                    Belum ada riwayat transaksi masuk maupun keluar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($riwayatTransaksi->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $riwayatTransaksi->links() }}
                </div>
            @endif
        </div>
    </div>
</body>

</html>