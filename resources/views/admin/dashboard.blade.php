@extends('layouts.admin')

@section('title', 'Ringkasan')
@section('page-heading', 'Ringkasan')

@section('content')
@php
    $laporanPetaData = $laporanPeta->map(function ($laporan) {
        return [
            'lat' => (float) $laporan->latitude,
            'lng' => (float) $laporan->longitude,
            'code' => $laporan->kode_laporan,
            'disaster' => $laporan->bencana?->nama_bencana ?? 'Tidak diketahui',
            'status' => ucfirst(str_replace('_', ' ', $laporan->status_laporan)),
            'date' => $laporan->created_at?->format('d/m/Y H:i') ?? '-',
        ];
    })->values();
@endphp

<div class="rl-admin-dashboard">
    <section class="rl-admin-dashboard-section">
        <div class="rl-admin-section-heading">
            <div>
                <h2>Ringkasan Keseluruhan</h2>
                <p>Gambaran umum kondisi Posko, pengungsi, dan persediaan logistik.</p>
            </div>
        </div>

        <div class="rl-admin-stat-grid">
            <article class="rl-admin-stat-card">
                <span class="rl-admin-stat-label">Total Posko</span>
                <strong>{{ number_format($statistik['total_posko']) }}</strong>
                <small>{{ number_format($statistik['posko_aktif']) }} Posko aktif</small>
            </article>
            <article class="rl-admin-stat-card">
                <span class="rl-admin-stat-label">Pengungsi Terdaftar</span>
                <strong>{{ number_format($statistik['total_pengungsi']) }}</strong>
                <small>Total pengungsi di seluruh Posko</small>
            </article>
            <article class="rl-admin-stat-card">
                <span class="rl-admin-stat-label">Total Unit Stok</span>
                <strong>{{ number_format($statistik['total_unit_stok']) }}</strong>
                <small>Jumlah unit barang tersedia</small>
            </article>
            <article class="rl-admin-stat-card is-critical">
                <span class="rl-admin-stat-label">Stok Kritis</span>
                <strong>{{ number_format($statistik['jumlah_stok_kritis']) }}</strong>
                <small>Catatan stok berstatus kritis</small>
            </article>
        </div>
    </section>

    <section class="rl-admin-panel">
        <div class="rl-admin-panel-heading">
            <div>
                <h2>Peta Laporan Warga</h2>
                <p>Lokasi laporan warga yang memiliki koordinat dan tersimpan di sistem.</p>
            </div>
            <div class="rl-admin-map-counts">
                <div><span>Total laporan</span><strong>{{ number_format($totalLaporanWarga) }}</strong></div>
                <div><span>Titik pada peta</span><strong>{{ number_format($laporanPeta->count()) }}</strong></div>
            </div>
        </div>
        @if ($laporanPeta->isNotEmpty())
            <div id="admin-report-overview-map" class="rl-admin-report-map" role="region" aria-label="Peta lokasi laporan warga"></div>
        @else
            <div class="rl-admin-empty-note" role="status">
                Belum ada laporan warga dengan koordinat lokasi yang valid. Peta akan ditampilkan setelah lokasi laporan tersedia.
            </div>
        @endif
    </section>

    <section class="rl-admin-panel">
        <div class="rl-admin-panel-heading">
            <div>
                <h2>Kelompok Rentan</h2>
                <p>Jumlah pengungsi berdasarkan kategori kelompok rentan.</p>
            </div>
        </div>
        <div class="rl-admin-detail-grid">
            <article class="rl-admin-detail-card"><span>Balita</span><strong>{{ number_format($statistik['total_balita']) }}</strong></article>
            <article class="rl-admin-detail-card"><span>Lansia</span><strong>{{ number_format($statistik['total_lansia']) }}</strong></article>
            <article class="rl-admin-detail-card"><span>Ibu Hamil</span><strong>{{ number_format($statistik['total_ibu_hamil']) }}</strong></article>
        </div>
    </section>

    <section class="rl-admin-panel">
        <div class="rl-admin-panel-heading">
            <div>
                <h2>Statistik per Posko</h2>
                <p>Rincian pengungsi terdaftar dan kelompok rentan di setiap Posko.</p>
            </div>
            <span class="rl-admin-table-note">Pengungsi dihitung dengan status Terdaftar.</span>
        </div>
        <div class="rl-admin-table-wrap">
            <table class="rl-admin-table">
                <thead>
                    <tr>
                        <th>Posko</th><th>Kecamatan</th><th>Status</th>
                        <th class="is-number">Pengungsi</th><th class="is-number">Balita</th>
                        <th class="is-number">Lansia</th><th class="is-number">Ibu Hamil</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarPosko as $posko)
                        <tr>
                            <td><strong>{{ $posko->nama_posko }}</strong><small>{{ $posko->kode_posko }}</small></td>
                            <td>{{ $posko->kecamatan }}</td>
                            <td><span class="rl-admin-status">{{ ucfirst(str_replace('_', ' ', $posko->status_operasional)) }}</span></td>
                            <td class="is-number">{{ number_format($posko->total_pengungsi) }}</td>
                            <td class="is-number">{{ number_format($posko->total_balita) }}</td>
                            <td class="is-number">{{ number_format($posko->total_lansia) }}</td>
                            <td class="is-number">{{ number_format($posko->total_ibu_hamil) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="rl-admin-empty-cell">Belum ada data Posko.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="rl-admin-panel">
        <div class="rl-admin-panel-heading">
            <div>
                <h2>Kondisi Stok Seluruh Posko</h2>
                <p>Jumlah catatan stok berdasarkan status ketersediaannya.</p>
            </div>
        </div>
        <div class="rl-admin-detail-grid">
            <article class="rl-admin-detail-card is-safe"><span>Aman</span><strong>{{ number_format($statistik['jumlah_stok_aman']) }}</strong></article>
            <article class="rl-admin-detail-card is-low"><span>Menipis</span><strong>{{ number_format($statistik['jumlah_stok_menipis']) }}</strong></article>
            <article class="rl-admin-detail-card is-critical"><span>Kritis</span><strong>{{ number_format($statistik['jumlah_stok_kritis']) }}</strong></article>
        </div>
    </section>
</div>
@endsection

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        (() => {
            const element = document.getElementById('admin-report-overview-map');
            if (!element || typeof L === 'undefined') return;

            const reports = @json($laporanPetaData);
            if (!Array.isArray(reports) || reports.length === 0) return;

            const map = L.map(element).setView([-8.1077172, 112.9224087], 9);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
            }).addTo(map);

            const bounds = [];
            reports.forEach(report => {
                const marker = L.marker([report.lat, report.lng]).addTo(map);
                const popup = document.createElement('div');
                const title = document.createElement('strong');
                title.textContent = report.code;
                const details = document.createElement('div');
                details.textContent = report.disaster + ' · ' + report.date;
                const status = document.createElement('div');
                status.textContent = 'Status: ' + report.status;
                popup.append(title, details, status);
                marker.bindPopup(popup);
                bounds.push([report.lat, report.lng]);
            });

            if (bounds.length) map.fitBounds(bounds, { padding: [24, 24], maxZoom: 13 });
            requestAnimationFrame(() => map.invalidateSize());
        })();
    </script>
@endpush
