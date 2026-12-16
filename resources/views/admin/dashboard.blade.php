@extends('layouts.admin')

@section('title', 'Ringkasan')
@section('page-heading', 'Ringkasan')

@section('content')
<div class="space-y-5">
        <section>
            <h2 class="mb-3 text-lg font-bold text-slate-800">Ringkasan Keseluruhan</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <article class="rounded-xl bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Total Posko</p>
                    <p class="mt-1 text-2xl font-bold">{{ number_format($statistik['total_posko']) }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ number_format($statistik['posko_aktif']) }} Posko aktif</p>
                </article>
                <article class="rounded-xl bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Pengungsi Terdaftar</p>
                    <p class="mt-1 text-2xl font-bold">{{ number_format($statistik['total_pengungsi']) }}</p>
                </article>
                <article class="rounded-xl bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Total Unit Stok</p>
                    <p class="mt-1 text-2xl font-bold">{{ number_format($statistik['total_unit_stok']) }}</p>
                </article>
                <article class="rounded-xl bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Stok Kritis</p>
                    <p class="mt-1 text-2xl font-bold text-red-700">{{ number_format($statistik['jumlah_stok_kritis']) }}</p>
                    <p class="mt-1 text-xs text-slate-500">Catatan stok per barang dan Posko</p>
                </article>
            </div>
        </section>

        <section class="rounded-xl bg-white p-6 shadow-sm">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-800">Peta Laporan Warga</h2>
                    <p class="mt-1 text-sm text-slate-500">Lokasi laporan warga yang memiliki koordinat dan tersimpan di sistem.</p>
                </div>
                <div class="flex gap-4 text-sm">
                    <div>
                        <p class="text-xs text-slate-500">Total laporan</p>
                        <p class="font-bold text-slate-800">{{ number_format($totalLaporanWarga) }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Titik pada peta</p>
                        <p class="font-bold text-slate-800">{{ number_format($laporanPeta->count()) }}</p>
                    </div>
                </div>
            </div>
            <div id="admin-report-overview-map" class="rl-admin-report-map" role="region" aria-label="Peta lokasi laporan warga"></div>
            @if ($laporanPeta->isEmpty())
                <p class="mt-3 text-sm text-slate-500">Belum ada laporan warga dengan koordinat lokasi yang valid.</p>
            @endif
        </section>

        <section class="rounded-xl bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-800">Kelompok Rentan</h2>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Balita</p>
                    <p class="text-xl font-bold">{{ number_format($statistik['total_balita']) }}</p>
                </div>
                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Lansia</p>
                    <p class="text-xl font-bold">{{ number_format($statistik['total_lansia']) }}</p>
                </div>
                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Ibu Hamil</p>
                    <p class="text-xl font-bold">{{ number_format($statistik['total_ibu_hamil']) }}</p>
                </div>
            </div>
        </section>

        <section class="rounded-xl bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-slate-800">Statistik per Posko</h2>
                <p class="text-xs text-slate-500">Pengungsi dihitung dengan status Terdaftar.</p>
            </div>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-3">Posko</th>
                            <th class="px-3 py-3">Kecamatan</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-3 py-3 text-right">Pengungsi</th>
                            <th class="px-3 py-3 text-right">Balita</th>
                            <th class="px-3 py-3 text-right">Lansia</th>
                            <th class="px-3 py-3 text-right">Ibu Hamil</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarPosko as $posko)
                            <tr>
                                <td class="px-3 py-3">
                                    <p class="font-semibold text-slate-800">{{ $posko->nama_posko }}</p>
                                    <p class="text-xs text-slate-500">{{ $posko->kode_posko }}</p>
                                </td>
                                <td class="px-3 py-3">{{ $posko->kecamatan }}</td>
                                <td class="px-3 py-3">{{ ucfirst(str_replace('_', ' ', $posko->status_operasional)) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($posko->total_pengungsi) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($posko->total_balita) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($posko->total_lansia) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($posko->total_ibu_hamil) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-3 py-6 text-center text-slate-500">Belum ada data Posko.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-xl bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-800">Kondisi Stok Seluruh Posko</h2>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Aman</p>
                    <p class="text-xl font-bold">{{ number_format($statistik['jumlah_stok_aman']) }}</p>
                </div>
                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Menipis</p>
                    <p class="text-xl font-bold">{{ number_format($statistik['jumlah_stok_menipis']) }}</p>
                </div>
                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Kritis</p>
                    <p class="text-xl font-bold text-red-700">{{ number_format($statistik['jumlah_stok_kritis']) }}</p>
                </div>
            </div>
        </section>
    </div>

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush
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

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        (() => {
            const element = document.getElementById('admin-report-overview-map');
            if (!element || typeof L === 'undefined') return;
            const reports = @json($laporanPetaData);
            const map = L.map(element).setView([-8.1077172, 112.9224087], 9);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
            }).addTo(map);
            const bounds = [];
            reports.forEach(report => {
                const marker = L.marker([report.lat, report.lng]).addTo(map);
                marker.bindPopup('<strong>' + report.code + '</strong><br>' +
                    report.disaster + '<br>' + report.date + '<br>Status: ' + report.status);
                bounds.push([report.lat, report.lng]);
            });
            if (bounds.length) map.fitBounds(bounds, { padding: [24, 24], maxZoom: 13 });
            setTimeout(() => map.invalidateSize(), 100);
        })();
    </script>
@endpush\n@endsection
