<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta Sebaran Posko — RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <style>
        #posko-map { min-height: 430px; z-index: 0; }
        .leaflet-popup-content { min-width: 190px; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-5">
            <div>
                <h1 class="text-xl font-bold">RescuLuma</h1>
                <p class="mt-1 text-sm text-slate-600">Peta Sebaran Posko dan Informasi Operasional</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('audit-publik.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Audit Logistik</a>
                <a href="{{ route('laporan-warga.create') }}" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Lapor Kondisi Darurat</a>
                @auth
                    <span class="text-sm text-slate-600">Masuk sebagai <strong>{{ auth()->user()->nama }}</strong></span>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">Login Petugas</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl space-y-6 px-5 py-8">
        <section class="flex flex-col gap-4 rounded-xl border border-red-200 bg-red-50 p-6 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-bold text-red-900">Mengalami atau melihat kondisi darurat?</h2>
                <p class="mt-1 text-sm text-red-800">Kirim laporan kondisi darurat agar petugas Posko terdekat yang sedang piket dapat menindaklanjuti.</p>
            </div>
            <a href="{{ route('laporan-warga.create') }}" class="inline-flex shrink-0 items-center justify-center rounded-lg bg-red-600 px-6 py-3 text-sm font-bold text-white shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
                Lapor Kondisi Darurat
            </a>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold">Peta Posko Terverifikasi</h2>
                    <p class="mt-1 text-sm text-slate-600">Peta hanya menampilkan Posko yang telah disetujui oleh Super Admin.</p>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-semibold text-slate-700">{{ $poskos->count() }} Posko</span>
            </div>
            <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-xs text-slate-600">
                <span class="inline-flex items-center gap-2"><i class="h-3 w-3 rounded-full bg-green-600"></i>Aktif</span>
                <span class="inline-flex items-center gap-2"><i class="h-3 w-3 rounded-full bg-amber-500"></i>Butuh Bantuan</span>
                <span class="inline-flex items-center gap-2"><i class="h-3 w-3 rounded-full bg-slate-500"></i>Tidak Aktif</span>
                <span class="inline-flex items-center gap-2"><i class="h-3 w-3 rounded-full bg-red-600"></i>Penuh</span>
            </div>
            <div id="posko-map" class="mt-4 overflow-hidden rounded-lg border border-slate-200" role="region" aria-label="Peta lokasi Posko"></div>
            @if ($poskos->isEmpty())
                <p class="mt-3 text-sm text-slate-500">Belum ada Posko disetujui yang memiliki koordinat lokasi.</p>
            @endif
        </section>

        <section class="space-y-3">
            <div>
                <h2 class="text-lg font-bold">Daftar Posko</h2>
                <p class="mt-1 text-sm text-slate-600">Informasi lokasi dan status operasional Posko yang telah disetujui.</p>
            </div>
            @forelse ($poskos as $posko)
                @php
                    $statusLabel = [
                        'aktif' => 'Aktif',
                        'butuh_bantuan' => 'Butuh Bantuan',
                        'tidak_aktif' => 'Tidak Aktif',
                        'penuh' => 'Penuh',
                    ][$posko['status']] ?? ucfirst(str_replace('_', ' ', $posko['status']));
                    $statusClass = [
                        'aktif' => 'bg-green-100 text-green-800',
                        'butuh_bantuan' => 'bg-amber-100 text-amber-800',
                        'tidak_aktif' => 'bg-slate-100 text-slate-700',
                        'penuh' => 'bg-red-100 text-red-800',
                    ][$posko['status']] ?? 'bg-slate-100 text-slate-700';
                @endphp
                <article class="rounded-xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="font-semibold">{{ $posko['nama'] }}</h3>
                            <p class="mt-1 text-xs text-slate-500">{{ $posko['kode'] }} · {{ ucfirst($posko['jenis']) }}</p>
                        </div>
                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">{{ $statusLabel }}</span>
                    </div>
                    <p class="mt-3 text-sm text-slate-600">{{ $posko['alamat'] }}, Desa {{ $posko['desa'] }}, Kecamatan {{ $posko['kecamatan'] }}</p>
                    @if ($posko['bencana'])
                        <p class="mt-1 text-xs text-slate-500">Bencana: {{ $posko['bencana'] }}</p>
                    @endif
                    <p class="mt-2 text-xs text-slate-500">Kapasitas: {{ number_format($posko['kapasitas'], 0, ',', '.') }} orang</p>
                    <a class="mt-3 inline-block text-sm font-semibold text-orange-700 hover:underline" target="_blank" rel="noopener noreferrer" href="https://www.openstreetmap.org/?mlat={{ $posko['latitude'] }}&mlon={{ $posko['longitude'] }}#map=17/{{ $posko['latitude'] }}/{{ $posko['longitude'] }}">Lihat lokasi lebih besar</a>
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Belum ada Posko yang dapat ditampilkan.</div>
            @endforelse
        </section>
    </main>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        const poskoData = @js($poskos);
        const map = L.map('posko-map').setView([-2.5, 118], 5);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(map);

        const warnaStatus = {
            aktif: '#16a34a',
            butuh_bantuan: '#d97706',
            tidak_aktif: '#64748b',
            penuh: '#dc2626'
        };
        const labelStatus = {
            aktif: 'Aktif',
            butuh_bantuan: 'Butuh Bantuan',
            tidak_aktif: 'Tidak Aktif',
            penuh: 'Penuh'
        };
        const bounds = [];

        poskoData.forEach((posko) => {
            const titik = [posko.latitude, posko.longitude];
            bounds.push(titik);

            const marker = L.circleMarker(titik, {
                radius: 9,
                color: '#ffffff',
                weight: 2,
                fillColor: warnaStatus[posko.status] || '#64748b',
                fillOpacity: 1
            }).addTo(map);

            const popup = document.createElement('div');
            const nama = document.createElement('strong');
            nama.textContent = posko.nama;
            const detail = document.createElement('p');
            detail.className = 'mt-1';
            detail.textContent = posko.alamat + ', ' + posko.desa + ', ' + posko.kecamatan;
            const status = document.createElement('p');
            status.className = 'mt-1 font-semibold';
            status.textContent = 'Status: ' + (labelStatus[posko.status] || posko.status);
            popup.append(nama, detail, status);
            marker.bindPopup(popup);
        });

        if (bounds.length === 1) {
            map.setView(bounds[0], 14);
        } else if (bounds.length > 1) {
            map.fitBounds(bounds, { padding: [30, 30] });
        }
    </script>
</body>
</html>
