<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan Posko — RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 p-6 text-slate-800">
    <main class="mx-auto max-w-4xl space-y-6">
        <header class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <a href="{{ route('posko.dashboard') }}" class="text-sm text-slate-500 hover:text-orange-600">&larr; Kembali ke Dashboard</a>
            <h1 class="mt-3 text-xl font-bold">Pengajuan Posko Baru</h1>
            <p class="mt-1 text-sm text-slate-500">Lengkapi informasi Posko. Pengajuan akan diperiksa oleh Super Admin sebelum Posko dapat digunakan.</p>
        </header>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <ul class="list-inside list-disc space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        @if ($sudahMengajukan)
            <section class="rounded-xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-900">
                Pengajuan Anda masih menunggu pemeriksaan Super Admin. Anda belum dapat mengirim pengajuan baru.
            </section>
        @else
            <form method="POST" action="{{ route('posko.pengajuan.store') }}" class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm md:grid-cols-2">
                @csrf
                <div class="md:col-span-2">
                    <label for="id_bencana" class="mb-1 block text-sm font-medium">Bencana terkait *</label>
                    <select id="id_bencana" name="id_bencana" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Pilih bencana aktif</option>
                        @foreach ($daftarBencana as $bencana)
                            <option value="{{ $bencana->id }}" @selected(old('id_bencana') == $bencana->id)>{{ $bencana->nama_bencana }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="nama_posko" class="mb-1 block text-sm font-medium">Nama Posko *</label>
                    <input id="nama_posko" name="nama_posko" value="{{ old('nama_posko') }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="jenis_posko" class="mb-1 block text-sm font-medium">Jenis Posko *</label>
                    <select id="jenis_posko" name="jenis_posko" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Pilih jenis</option>
                        @foreach (['utama' => 'Utama', 'pengungsian' => 'Pengungsian', 'kesehatan' => 'Kesehatan', 'logistik' => 'Logistik'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('jenis_posko') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="kecamatan" class="mb-1 block text-sm font-medium">Kecamatan *</label>
                    <input id="kecamatan" name="kecamatan" value="{{ old('kecamatan') }}" required maxlength="100" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="desa" class="mb-1 block text-sm font-medium">Desa *</label>
                    <input id="desa" name="desa" value="{{ old('desa') }}" required maxlength="100" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label for="alamat_lengkap" class="mb-1 block text-sm font-medium">Alamat Lengkap *</label>
                    <textarea id="alamat_lengkap" name="alamat_lengkap" rows="3" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('alamat_lengkap') }}</textarea>
                </div>
                <div>
                    <label for="latitude" class="mb-1 block text-sm font-medium">Latitude *</label>
                    <input id="latitude" type="number" step="any" min="-90" max="90" name="latitude" value="{{ old('latitude') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="longitude" class="mb-1 block text-sm font-medium">Longitude *</label>
                    <input id="longitude" type="number" step="any" min="-180" max="180" name="longitude" value="{{ old('longitude') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="kapasitas_maks" class="mb-1 block text-sm font-medium">Kapasitas Maksimum *</label>
                    <input id="kapasitas_maks" type="number" min="1" name="kapasitas_maks" value="{{ old('kapasitas_maks') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="nama_koordinator" class="mb-1 block text-sm font-medium">Nama Koordinator *</label>
                    <input id="nama_koordinator" name="nama_koordinator" value="{{ old('nama_koordinator') }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label for="no_hp_koordinator" class="mb-1 block text-sm font-medium">Nomor Telepon Koordinator *</label>
                    <input id="no_hp_koordinator" name="no_hp_koordinator" value="{{ old('no_hp_koordinator') }}" required maxlength="20" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex justify-end border-t border-slate-100 pt-4 md:col-span-2">
                    <button type="submit" class="rounded-lg bg-orange-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">Kirim Pengajuan</button>
                </div>
            </form>
        @endif
    </main>
</body>
</html>
