<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Logistik Posko - RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 text-slate-800 antialiased">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Pengajuan Suplai & Redistribusi Logistik</h1>
                <p class="text-sm text-slate-600 mt-1">
                    Posko: <span class="font-semibold text-orange-600">{{ auth()->user()->posko?->nama_posko }}</span>
                </p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('posko.stok.index') }}"
                    class="px-4 py-2 text-sm font-medium bg-white border border-slate-300 rounded-lg hover:bg-slate-100">
                    &larr; Kembali ke Stok & Transaksi
                </a>
                <a href="{{ route('posko.dashboard') }}"
                    class="px-4 py-2 text-sm font-medium bg-slate-800 text-white rounded-lg hover:bg-slate-900">
                    Dashboard Posko
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Peringatan Otomatis Stok Kritis & Menipis --}}
        <div class="bg-white rounded-2xl border border-orange-200 shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Peringatan Stok Kritis & Menipis di Posko Ini</h2>
                    <p class="text-xs text-slate-500">Klik tombol ajukan cepat untuk mengisi formulir permintaan
                        logistik berdasarkan kalkulasi kebutuhan pengungsi.</p>
                </div>
                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-orange-100 text-orange-700">
                    {{ $stokPerluRestock->count() }} Item Perlu Suplai
                </span>
            </div>

            @if ($stokPerluRestock->isEmpty())
                <p class="text-sm text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl p-4">
                    Seluruh komoditas logistik di posko Anda saat ini berstatus <strong>Aman</strong>.
                </p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($stokPerluRestock as $stok)
                        @php
                            $isKritis = $stok->status_stok === 'kritis';
                        @endphp
                        <div
                            class="rounded-xl border p-4 flex flex-col justify-between {{ $isKritis ? 'border-rose-300 bg-rose-50/50' : 'border-amber-300 bg-amber-50/50' }}">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-mono text-slate-500">{{ $stok->item?->kode_barang }}</span>
                                    <span
                                        class="px-2.5 py-0.5 text-xs font-bold uppercase rounded-full {{ $isKritis ? 'bg-rose-600 text-white' : 'bg-amber-500 text-white' }}">
                                        {{ $stok->status_stok }}
                                    </span>
                                </div>
                                <h3 class="font-bold text-slate-900 mt-1">{{ $stok->item?->nama_barang }}</h3>
                                <p class="text-xs text-slate-600 mt-1">
                                    Tersedia: <strong>{{ $stok->jumlah_tersedia }} {{ $stok->item?->satuan }}</strong>
                                    (Batas kritis efektif:
                                    {{ $stok->kalkulasi['batas_kritis_efektif'] ?? $stok->ambang_batas_kritis }})
                                </p>
                            </div>
                            <button type="button"
                                onclick="isiFormCepat({{ $stok->id_item_logistik }}, {{ $stok->saran_jumlah_request }}, '{{ $isKritis ? 'darurat' : 'tinggi' }}')"
                                class="mt-4 w-full py-2 px-3 text-xs font-semibold text-white rounded-lg transition {{ $isKritis ? 'bg-rose-600 hover:bg-rose-700' : 'bg-amber-600 hover:bg-amber-700' }}">
                                Ajukan Cepat (+{{ $stok->saran_jumlah_request }} {{ $stok->item?->satuan }})
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Form Pengajuan Request Logistik --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <h2 class="text-base font-bold text-slate-900 mb-4">Formulir Permintaan Logistik ke BPBD</h2>
            <form action="{{ route('posko.request-logistik.store') }}" method="POST"
                class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Komoditas Logistik *</label>
                    <select id="id_item_logistik" name="id_item_logistik" required
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                        <option value="">-- Pilih Barang --</option>
                        @foreach ($daftarItem as $item)
                            <option value="{{ $item->id }}" @selected(old('id_item_logistik') == $item->id)>
                                [{{ $item->kode_barang }}] {{ $item->nama_barang }} ({{ $item->satuan }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Diminta *</label>
                    <input type="number" id="jumlah_diminta" name="jumlah_diminta" min="1"
                        value="{{ old('jumlah_diminta') }}" required
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500"
                        placeholder="Contoh: 50">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tingkat Urgensi *</label>
                    <select id="tingkat_urgensi" name="tingkat_urgensi" required
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                        @foreach ($urgensiOptions as $val => $label)
                            <option value="{{ $val }}" @selected(old('tingkat_urgensi', 'tinggi') === $val)>{{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sumber Pengadaan *</label>
                    <select id="sumber_pengadaan" name="sumber_pengadaan" required
                        onchange="toggleSumberPosko(this.value)"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                        @foreach ($sumberOptions as $val => $label)
                            <option value="{{ $val }}" @selected(old('sumber_pengadaan', 'bpbd') === $val)>{{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="wrapper_sumber_posko" class="{{ old('sumber_pengadaan') === 'posko_lain' ? '' : 'hidden' }}">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Usulan Posko Sumber
                        (Opsional)</label>
                    <select name="id_sumber_posko"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                        <option value="">-- Biarkan BPBD Menentukan --</option>
                        @foreach ($poskoLain as $p)
                            <option value="{{ $p->id }}" @selected(old('id_sumber_posko') == $p->id)>
                                {{ $p->nama_posko }} ({{ $p->kecamatan }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2 lg:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Kebutuhan Lapangan</label>
                    <textarea name="catatan" rows="2"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500"
                        placeholder="Jelaskan kondisi pengungsi atau kebutuhan mendesak di posko...">{{ old('catatan') }}</textarea>
                </div>

                <div class="md:col-span-2 lg:col-span-3 flex justify-end">
                    <button type="submit"
                        class="px-5 py-2.5 bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold rounded-lg transition">
                        Kirim Permintaan Logistik
                    </button>
                </div>
            </form>
        </div>

        {{-- Riwayat Pengajuan Posko --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200">
                <h2 class="text-base font-bold text-slate-900">Riwayat Permintaan Logistik Posko</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Kode & Tanggal</th>
                            <th class="px-4 py-3 text-left">Barang</th>
                            <th class="px-4 py-3 text-left">Diminta / Disetujui</th>
                            <th class="px-4 py-3 text-left">Sumber & Urgensi</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-right">Tindak Lanjut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($daftarRequest as $req)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-mono font-semibold text-slate-900">{{ $req->kode_request }}</div>
                                    <div class="text-xs text-slate-500">{{ $req->created_at->format('d M Y H:i') }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-900">{{ $req->item?->nama_barang }}</div>
                                    <div class="text-xs text-slate-500">{{ $req->item?->kode_barang }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div>Diminta: <strong>{{ $req->jumlah_diminta }} {{ $req->item?->satuan }}</strong>
                                    </div>
                                    @if ($req->jumlah_disetujui !== null)
                                        <div class="text-xs text-emerald-700">Disetujui: <strong>{{ $req->jumlah_disetujui }}
                                                {{ $req->item?->satuan }}</strong></div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-xs font-medium uppercase text-slate-700">
                                        {{ str_replace('_', ' ', $req->sumber_pengadaan) }}
                                        @if ($req->sumberPosko)
                                            ({{ $req->sumberPosko->nama_posko }})
                                        @endif
                                    </div>
                                    <span
                                        class="inline-block mt-1 px-2 py-0.5 text-xs font-semibold rounded bg-slate-100 text-slate-700 uppercase">
                                        {{ $req->tingkat_urgensi }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-1 text-xs font-bold uppercase rounded-full
                                            @if($req->status === 'menunggu') bg-amber-100 text-amber-800
                                            @elseif(in_array($req->status, ['disetujui', 'ditindaklanjuti'])) bg-blue-100 text-blue-800
                                            @elseif($req->status === 'dipenuhi') bg-emerald-100 text-emerald-800
                                            @else bg-rose-100 text-rose-800 @endif">
                                        {{ $req->status }}
                                    </span>
                                    @if ($req->catatan)
                                        <p class="text-xs text-slate-500 mt-1 max-w-xs">{{ $req->catatan }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if (in_array($req->status, ['disetujui', 'ditindaklanjuti'], true))
                                        <form action="{{ route('posko.request-logistik.terima', $req) }}" method="POST"
                                            onsubmit="return confirm('Konfirmasi logistik telah tiba di posko? Stok akan otomatis ditambahkan.')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg">
                                                Konfirmasi Diterima
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                    Belum ada riwayat permintaan logistik dari posko ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-slate-200">
                {{ $daftarRequest->links() }}
            </div>
        </div>
    </div>

    <script>
        function isiFormCepat(itemId, jumlah, urgensi) {
            document.getElementById('id_item_logistik').value = itemId;
            document.getElementById('jumlah_diminta').value = jumlah;
            document.getElementById('tingkat_urgensi').value = urgensi;
            document.getElementById('jumlah_diminta').focus();
        }

        function toggleSumberPosko(val) {
            const wrapper = document.getElementById('wrapper_sumber_posko');
            if (val === 'posko_lain') {
                wrapper.classList.remove('hidden');
            } else {
                wrapper.classList.add('hidden');
            }
        }
    </script>
</body>

</html>