@extends('layouts.public')

@section('title', 'Beranda')

@section('content')
<div class="rl-home">
    <section class="rl-hero" aria-labelledby="hero-title">
        <div class="rl-hero-backdrop" aria-hidden="true">
            <div class="rl-mountain rl-mountain-back"></div>
            <div class="rl-mountain rl-mountain-front"></div>
        </div>
        <div class="rl-container rl-hero-inner">
            <div class="rl-hero-copy">
                <span class="rl-eyebrow"><span></span> Sistem Informasi Tanggap Darurat Lumajang</span>
                <h1 id="hero-title">Koordinasi Cepat<br>di Lereng <em>Semeru.</em></h1>
                <p>Lihat informasi Posko, pantau kebutuhan logistik, dan sampaikan laporan darurat dalam satu tempat.</p>
                <div class="rl-hero-actions">
                    <a class="rl-btn rl-btn-dark" href="#peta-posko">Lihat Peta &amp; Data Posko <span aria-hidden="true">→</span></a>
                    <a class="rl-btn rl-btn-outline" href="{{ route('laporan-warga.create') }}">Buat Laporan Warga</a>
                </div>
                <div class="rl-hero-note"><span class="rl-live-dot"></span> Informasi Posko terverifikasi untuk masyarakat</div>
            </div>
            <aside class="rl-welcome-card">
                <span class="rl-card-kicker">AKSES PUBLIK</span>
                <div class="rl-card-icon" aria-hidden="true">R</div>
                <h2>Selamat Datang di RescuLuma</h2>
                <p>Akses informasi kebencanaan dan layanan pelaporan tanpa perlu membuat akun.</p>
                <a class="rl-btn rl-btn-dark rl-btn-full" href="#peta-posko">Lihat Peta &amp; Data Posko</a>
                <a class="rl-btn rl-btn-card-outline rl-btn-full" href="{{ route('laporan-warga.create') }}">Buat Laporan Warga</a>
            </aside>
        </div>
        <a class="rl-scroll-cue" href="#peta-posko"><span></span> Gulir untuk melihat informasi Posko</a>
    </section>

    <section id="peta-posko" class="rl-container rl-map-section">
        <div class="rl-section-heading">
            <div>
                <span class="rl-section-kicker">INFORMASI PUBLIK</span>
                <h2>Peta Posko Terverifikasi</h2>
                <p>Pantau lokasi dan status operasional Posko yang telah disetujui.</p>
            </div>
            <span class="rl-count-pill">{{ $poskos->count() }} Posko terdaftar</span>
        </div>

        <div class="rl-map-card">
            <div class="rl-map-toolbar">
                <div class="rl-map-legend">
                    <span><i class="rl-status-dot is-active"></i> Aktif</span>
                    <span><i class="rl-status-dot is-help"></i> Butuh Bantuan</span>
                    <span><i class="rl-status-dot is-inactive"></i> Tidak Aktif</span>
                    <span><i class="rl-status-dot is-full"></i> Penuh</span>
                </div>
                <span class="rl-map-caption">Peta lokasi Posko di Indonesia</span>
            </div>
            <div id="posko-map" role="region" aria-label="Peta lokasi Posko"></div>
            @if ($poskos->isEmpty())
                <p class="rl-empty-note">Belum ada Posko disetujui yang memiliki koordinat lokasi.</p>
            @endif
        </div>

        <div class="rl-list-heading">
            <div>
                <h2>Daftar Posko</h2>
                <p>Lokasi dan status operasional Posko yang tersedia.</p>
            </div>
        </div>
        <div class="rl-posko-grid">
            @forelse ($poskos as $posko)
                @php
                    $statusLabel = [
                        'aktif' => 'Aktif',
                        'butuh_bantuan' => 'Butuh Bantuan',
                        'tidak_aktif' => 'Tidak Aktif',
                        'penuh' => 'Penuh',
                    ][$posko['status']] ?? ucfirst(str_replace('_', ' ', $posko['status']));
                    $statusClass = [
                        'aktif' => 'is-active',
                        'butuh_bantuan' => 'is-help',
                        'tidak_aktif' => 'is-inactive',
                        'penuh' => 'is-full',
                    ][$posko['status']] ?? 'is-inactive';
                @endphp
                <article class="rl-posko-card">
                    <div class="rl-posko-card-top">
                        <span class="rl-posko-type">{{ ucfirst($posko['jenis']) }}</span>
                        <span class="rl-status-pill {{ $statusClass }}">{{ $statusLabel }}</span>
                    </div>
                    <h3>{{ $posko['nama'] }}</h3>
                    <p class="rl-posko-location">{{ $posko['desa'] }}, Kecamatan {{ $posko['kecamatan'] }}</p>
                    <p class="rl-posko-address">{{ $posko['alamat'] }}</p>
                    <div class="rl-posko-card-bottom">
                        <span>Kapasitas <strong>{{ number_format($posko['kapasitas'], 0, ',', '.') }} orang</strong></span>
                        <a target="_blank" rel="noopener noreferrer" href="https://www.openstreetmap.org/?mlat={{ $posko['latitude'] }}&amp;mlon={{ $posko['longitude'] }}#map=17/{{ $posko['latitude'] }}/{{ $posko['longitude'] }}">Lihat lokasi ↗</a>
                    </div>
                </article>
            @empty
                <div class="rl-empty-card">Belum ada Posko yang dapat ditampilkan.</div>
            @endforelse
        </div>
    </section>
</div>
@endsection

@push('scripts')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    const poskoData = @js($poskos);
    const map = L.map('posko-map').setView([-8.1, 112.9], 9);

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
@endpush
