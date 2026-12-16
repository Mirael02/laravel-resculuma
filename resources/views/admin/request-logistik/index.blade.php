<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Persetujuan Request Logistik - BPBD RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 text-slate-800 antialiased">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Antrean Permintaan & Redistribusi Logistik Posko</h1>
                <p class="text-sm text-slate-600 mt-1">Verifikasi kebutuhan logistik posko kritis dan tentukan sumber
                    suplai BPBD atau redistribusi antar-posko.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.redistribusi-logistik.index') }}"
                    class="px-4 py-2 text-sm font-semibold bg-orange-600 text-white rounded-lg hover:bg-orange-700">
                    Smart Logistics Redistribution
                </a>
                <a href="{{ route('admin.dashboard') }}"
                    class="px-4 py-2 text-sm font-medium bg-slate-800 text-white rounded-lg hover:bg-slate-900">
                    &larr; Dashboard Super Admin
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

        {{-- Kartu Ringkasan --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-xl border border-slate-200">
                <div class="text-xs text-slate-500">Menunggu Verifikasi</div>
                <div class="text-2xl font-bold text-amber-600 mt-1">{{ $statistik['menunggu'] }}</div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200">
                <div class="text-xs text-slate-500">Urgensi Darurat Aktif</div>
                <div class="text-2xl font-bold text-rose-600 mt-1">{{ $statistik['darurat'] }}</div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200">
                <div class="text-xs text-slate-500">Disetujui / Dikirim</div>
                <div class="text-2xl font-bold text-blue-600 mt-1">{{ $statistik['dalam_pengiriman'] }}</div>
            </div>
            <div class="bg-white p-4 rounded-xl border border-slate-200">
                <div class="text-xs text-slate-500">Sudah Dipenuhi Posko</div>
                <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $statistik['dipenuhi'] }}</div>
            </div>
        </div>

        {{-- Filter --}}
        <form method="GET" action="{{ route('admin.request-logistik.index') }}"
            class="bg-white p-4 rounded-xl border border-slate-200 flex flex-wrap gap-3 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Filter Status</label>
                <select name="status" class="rounded-lg border-slate-300 text-sm">
                    <option value="">Semua Status</option>
                    @foreach (['menunggu', 'disetujui', 'ditindaklanjuti', 'dipenuhi', 'ditolak'] as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Filter Urgensi</label>
                <select name="tingkat_urgensi" class="rounded-lg border-slate-300 text-sm">
                    <option value="">Semua Urgensi</option>
                    @foreach (['darurat', 'tinggi', 'sedang', 'rendah'] as $urg)
                        <option value="{{ $urg }}" @selected(request('tingkat_urgensi') === $urg)>{{ ucfirst($urg) }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit"
                class="px-4 py-2 bg-orange-600 text-white text-sm font-semibold rounded-lg hover:bg-orange-700">
                Terapkan Filter
            </button>
            <a href="{{ route('admin.request-logistik.index') }}"
                class="px-4 py-2 bg-slate-100 text-slate-700 text-sm font-medium rounded-lg hover:bg-slate-200">
                Reset
            </a>
        </form>

        {{-- Daftar Antrean --}}
        <div class="space-y-4">
            @forelse ($daftarRequest as $req)
                @php
                    $kandidatSumber = ($stokSurplusPosko[$req->id_item_logistik] ?? collect())
                        ->where('id_posko', '!=', $req->id_pemohon_posko);
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span
                                    class="font-mono text-xs font-bold px-2.5 py-0.5 rounded bg-slate-100 text-slate-700">{{ $req->kode_request }}</span>
                                <span class="px-2.5 py-0.5 text-xs font-bold uppercase rounded-full
                                            @if($req->tingkat_urgensi === 'darurat') bg-rose-600 text-white
                                            @elseif($req->tingkat_urgensi === 'tinggi') bg-amber-500 text-white
                                            @else bg-slate-200 text-slate-700 @endif">
                                    Urgensi: {{ $req->tingkat_urgensi }}
                                </span>
                                <span class="px-2.5 py-0.5 text-xs font-bold uppercase rounded-full
                                            @if($req->status === 'menunggu') bg-amber-100 text-amber-800
                                            @elseif(in_array($req->status, ['disetujui', 'ditindaklanjuti'])) bg-blue-100 text-blue-800
                                            @elseif($req->status === 'dipenuhi') bg-emerald-100 text-emerald-800
                                            @else bg-rose-100 text-rose-800 @endif">
                                    {{ $req->status }}
                                </span>
                            </div>
                            <h2 class="text-lg font-bold text-slate-900 mt-2">
                                {{ $req->poskoPemohon?->nama_posko }}
                                <span
                                    class="text-sm font-normal text-slate-500">({{ $req->poskoPemohon?->kecamatan }})</span>
                            </h2>
                            <p class="text-sm text-slate-700 mt-1">
                                Meminta: <strong>{{ $req->jumlah_diminta }} {{ $req->item?->satuan }}
                                    {{ $req->item?->nama_barang }}</strong>
                                &bull; Diajukan oleh {{ $req->pemohon?->nama }} pada
                                {{ $req->created_at->format('d M Y H:i') }}
                            </p>
                            @if ($req->catatan)
                                <p class="text-xs text-slate-600 bg-slate-50 border border-slate-200 rounded-lg p-2.5 mt-2">
                                    Catatan: {{ $req->catatan }}
                                </p>
                            @endif
                        </div>

                        {{-- Info Stok Posko Lain yang Aman --}}
                        <div class="bg-emerald-50/70 border border-emerald-200 rounded-xl p-3 text-xs max-w-sm">
                            <div class="font-bold text-emerald-900 mb-1">Ketersediaan Stok Aman di Posko Lain:</div>
                            @if ($kandidatSumber->isEmpty())
                                <span class="text-slate-600">Tidak ada posko lain berstatus aman untuk item ini (disarankan drop
                                    gudang BPBD).</span>
                            @else
                                <ul class="space-y-1 text-emerald-800">
                                    @foreach ($kandidatSumber as $sumber)
                                        <li>&bull; {{ $sumber->posko?->nama_posko }}: <strong>{{ $sumber->jumlah_tersedia }}
                                                {{ $req->item?->satuan }}</strong></li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>

                    {{-- Form Keputusan Super Admin --}}
                    @if (in_array($req->status, ['menunggu', 'disetujui'], true))
                        <form action="{{ route('admin.request-logistik.proses', $req) }}" method="POST"
                            class="mt-4 grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Keputusan *</label>
                                <select name="status" required class="w-full rounded-lg border-slate-300 text-sm">
                                    <option value="disetujui" @selected($req->status === 'disetujui')>Disetujui</option>
                                    <option value="ditindaklanjuti" @selected($req->status === 'ditindaklanjuti')>Ditindaklanjuti
                                        (Dikirim)</option>
                                    <option value="ditolak">Ditolak</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Disetujui</label>
                                <input type="number" name="jumlah_disetujui" min="0" max="{{ $req->jumlah_diminta }}"
                                    value="{{ $req->jumlah_disetujui ?? $req->jumlah_diminta }}"
                                    class="w-full rounded-lg border-slate-300 text-sm">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Sumber Pengadaan</label>
                                <select name="sumber_pengadaan" class="w-full rounded-lg border-slate-300 text-sm">
                                    <option value="bpbd" @selected($req->sumber_pengadaan === 'bpbd')>Gudang BPBD</option>
                                    <option value="posko_lain" @selected($req->sumber_pengadaan === 'posko_lain')>Redistribusi
                                        Posko Lain</option>
                                    <option value="donatur" @selected($req->sumber_pengadaan === 'donatur')>Alokasi Donatur
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Posko Sumber (Jika
                                    Redistribusi)</label>
                                <select name="id_sumber_posko" class="w-full rounded-lg border-slate-300 text-sm">
                                    <option value="">-- Tidak Perlu / Gudang BPBD --</option>
                                    @foreach ($daftarPosko->where('id', '!=', $req->id_pemohon_posko) as $p)
                                        <option value="{{ $p->id }}" @selected($req->id_sumber_posko == $p->id)>
                                            {{ $p->nama_posko }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <button type="submit"
                                    class="w-full py-2 px-4 bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold rounded-lg transition">
                                    Simpan Keputusan
                                </button>
                            </div>

                            <div class="md:col-span-5">
                                <input type="text" name="catatan" value="{{ $req->catatan }}"
                                    placeholder="Catatan persetujuan / instruksi pengiriman / alasan penolakan..."
                                    class="w-full rounded-lg border-slate-300 text-sm">
                            </div>
                        </form>
                    @else
                        <div class="mt-3 text-xs text-slate-500">
                            Diproses oleh: <strong>{{ $req->penyetuju?->nama ?? '-' }}</strong>
                            &bull; Jumlah disetujui: <strong>{{ $req->jumlah_disetujui ?? 0 }}
                                {{ $req->item?->satuan }}</strong>
                            @if ($req->status === 'ditindaklanjuti')
                                <p class="mt-2 font-semibold text-blue-700">Barang telah ditandai dikirim. Menunggu konfirmasi penerimaan dari posko pemohon.</p>
                            @elseif ($req->status === 'dipenuhi')
                                <p class="mt-2 font-semibold text-emerald-700">Penerimaan barang telah dikonfirmasi oleh posko pemohon.</p>
                            @elseif ($req->status === 'ditolak')
                                <p class="mt-2 font-semibold text-rose-700">Permintaan ditolak.</p>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-slate-500 text-sm">
                    Tidak ada permintaan logistik yang sesuai dengan filter saat ini.
                </div>
            @endforelse
        </div>

        <div>
            {{ $daftarRequest->links() }}
        </div>
    </div>
</body>

</html>