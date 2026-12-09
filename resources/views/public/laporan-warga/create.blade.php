<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lapor Kondisi Darurat — RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-3xl items-center justify-between px-5 py-5">
            <a href="{{ route('home') }}" class="text-lg font-bold">RescuLuma</a>
            <a href="{{ route('home') }}" class="text-sm font-semibold text-orange-700 hover:underline">Kembali ke Beranda</a>
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-5 py-8">
        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h1 class="text-2xl font-bold">Form Laporan Warga</h1>
            <p class="mt-2 text-sm text-slate-600">Laporkan kondisi darurat, kebutuhan mendesak, atau kejadian di sekitar Anda. Isi lokasi seakurat mungkin agar laporan dapat diteruskan ke Posko terdekat.</p>

            @if (session('status'))
                <div class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                    <p>{{ session('status') }}</p>
                    @if (session('kode_laporan'))
                        <p class="mt-2 font-bold">Kode laporan: {{ session('kode_laporan') }}</p>
                    @endif
                </div>
            @endif

            @if ($errors->any())
                <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    <p class="font-semibold">Periksa kembali data berikut:</p>
                    <ul class="mt-2 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($bencanas->isEmpty())
                <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">Saat ini belum ada data bencana aktif sehingga laporan belum dapat dikirim melalui formulir ini.</div>
            @else
                <form method="POST" action="{{ route('laporan-warga.store') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
                    @csrf
                    <div>
                        <label for="id_bencana" class="mb-1 block text-sm font-semibold">Bencana terkait</label>
                        <select id="id_bencana" name="id_bencana" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
                            <option value="">Pilih bencana</option>
                            @foreach ($bencanas as $bencana)
                                <option value="{{ $bencana->id }}" @selected(old('id_bencana') == $bencana->id)>{{ $bencana->nama_bencana }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="nama_pelapor" class="mb-1 block text-sm font-semibold">Nama pelapor</label>
                            <input id="nama_pelapor" name="nama_pelapor" value="{{ old('nama_pelapor') }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
                        </div>
                        <div>
                            <label for="no_whatsapp_pelapor" class="mb-1 block text-sm font-semibold">Nomor WhatsApp</label>
                            <input id="no_whatsapp_pelapor" name="no_whatsapp_pelapor" value="{{ old('no_whatsapp_pelapor') }}" required maxlength="20" inputmode="tel" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
                        </div>
                    </div>

                    <div>
                        <label for="kategori_pelapor" class="mb-1 block text-sm font-semibold">Kategori pelapor</label>
                        <select id="kategori_pelapor" name="kategori_pelapor" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
                            <option value="publik" @selected(old('kategori_pelapor', 'publik') === 'publik')>Masyarakat umum</option>
                            <option value="relawan" @selected(old('kategori_pelapor') === 'relawan')>Relawan</option>
                            <option value="petugas_posko" @selected(old('kategori_pelapor') === 'petugas_posko')>Petugas Posko</option>
                            <option value="lainnya" @selected(old('kategori_pelapor') === 'lainnya')>Lainnya</option>
                        </select>
                    </div>

                    <div>
                        <label for="deskripsi_kejadian" class="mb-1 block text-sm font-semibold">Deskripsi kejadian / kebutuhan</label>
                        <textarea id="deskripsi_kejadian" name="deskripsi_kejadian" rows="5" required minlength="10" maxlength="5000" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">{{ old('deskripsi_kejadian') }}</textarea>
                    </div>

                    <div>
                        <label for="lokasi_detail" class="mb-1 block text-sm font-semibold">Alamat atau keterangan lokasi</label>
                        <input id="lokasi_detail" name="lokasi_detail" value="{{ old('lokasi_detail') }}" required maxlength="255" placeholder="Dusun, desa, kecamatan, atau patokan lokasi" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="latitude" class="mb-1 block text-sm font-semibold">Latitude</label>
                            <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude') }}" required placeholder="-8.1542100" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
                        </div>
                        <div>
                            <label for="longitude" class="mb-1 block text-sm font-semibold">Longitude</label>
                            <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude') }}" required placeholder="113.0215400" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
                        </div>
                    </div>
                    <p class="-mt-3 text-xs text-slate-500">Masukkan koordinat titik kejadian. Pastikan koordinat sesuai lokasi laporan.</p>

                    <div>
                        <label for="foto_bukti" class="mb-1 block text-sm font-semibold">Foto pendukung (opsional)</label>
                        <input id="foto_bukti" name="foto_bukti" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="block w-full text-sm text-slate-600">
                        <p class="mt-1 text-xs text-slate-500">Format JPG, PNG, atau WEBP. Maksimal 5 MB.</p>
                    </div>

                    <button type="submit" class="w-full rounded-lg bg-orange-600 px-5 py-3 font-semibold text-white hover:bg-orange-700">Kirim Laporan</button>
                </form>
            @endif
        </section>
    </main>
</body>
</html>
