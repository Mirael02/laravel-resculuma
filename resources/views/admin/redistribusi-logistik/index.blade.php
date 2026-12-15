<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Logistics Redistribution - RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Smart Logistics Redistribution</h1>
                <p class="mt-1 text-sm text-slate-600">Rekomendasi pemindahan stok dari Posko surplus ke Posko yang mengalami kekurangan.</p>
            </div>
            <a href="{{ route('admin.dashboard') }}" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white">Kembali ke Dashboard</a>
        </header>

        <section class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
            Rekomendasi ini hanya berupa saran. Stok tidak berubah sampai Super Admin menekan tombol Jalankan Redistribusi.
            Sistem akan menghitung ulang surplus dan defisit sebelum transaksi disimpan.
        </section>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-semibold text-slate-900">Daftar Rekomendasi</h2>
                <span class="text-sm text-slate-500">{{ $rekomendasi->count() }} rekomendasi tersedia</span>
            </div>

            @if ($rekomendasi->isEmpty())
                <div class="mt-5 rounded-lg bg-slate-50 p-8 text-center text-sm text-slate-600">
                    Belum ada pasangan Posko surplus dan defisit yang dapat direkomendasikan.
                </div>
            @else
                <div class="mt-4 space-y-4">
                    @foreach ($rekomendasi as $row)
                        <article class="rounded-xl border border-slate-200 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="font-semibold text-slate-900">{{ $row['nama_barang'] }} <span class="font-normal text-slate-500">({{ $row['kode_barang'] }})</span></div>
                                    <div class="mt-1 text-sm text-slate-700">
                                        <strong>{{ $row['nama_posko_pengirim'] }}</strong>
                                        <span class="text-slate-500">mengirim ke</span>
                                        <strong>{{ $row['nama_posko_penerima'] }}</strong>
                                    </div>
                                    <div class="mt-1 text-xs text-slate-500">
                                        Jarak garis lurus:
                                        {{ $row['jarak_km'] !== null ? number_format($row['jarak_km'], 2, ',', '.') . ' km' : 'Koordinat belum lengkap' }}
                                    </div>
                                </div>
                                <div class="rounded-lg bg-emerald-50 px-3 py-2 text-right">
                                    <div class="text-xs text-emerald-700">Jumlah disarankan</div>
                                    <div class="text-xl font-bold text-emerald-800">{{ $row['jumlah_disarankan'] }} {{ $row['satuan'] }}</div>
                                </div>
                            </div>

                            <form action="{{ route('admin.redistribusi-logistik.jalankan') }}" method="POST"
                                class="mt-4 flex flex-wrap items-end gap-3"
                                onsubmit="return confirm('Jalankan redistribusi ini? Stok kedua Posko akan diperbarui dan transaksi audit akan dibuat.');">
                                @csrf
                                <input type="hidden" name="item_id" value="{{ $row['item_id'] }}">
                                <input type="hidden" name="id_posko_pengirim" value="{{ $row['id_posko_pengirim'] }}">
                                <input type="hidden" name="id_posko_penerima" value="{{ $row['id_posko_penerima'] }}">
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-700">Jumlah yang dijalankan</label>
                                    <input type="number" name="jumlah" min="1" max="{{ $row['jumlah_disarankan'] }}"
                                        value="{{ $row['jumlah_disarankan'] }}" required
                                        class="w-40 rounded-lg border-slate-300 text-sm">
                                </div>
                                <button type="submit" class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">
                                    Jalankan Redistribusi
                                </button>
                            </form>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </main>
</body>
</html>
