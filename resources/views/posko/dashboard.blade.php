@extends('layouts.posko')

@section('title', 'Ringkasan Posko')
@section('page-heading', 'Ringkasan operasional')

@section('content')
<div class="space-y-5">
<div class="rl-posko-dashboard">
    @if ($hasAssignedPosko)
        <section class="rl-posko-overview">
            <div class="rl-posko-overview-heading">
                <div>
                    <span class="rl-posko-eyebrow">RINGKASAN POSKO</span>
                    <h2>{{ $posko?->nama_posko ?? 'Posko Anda' }}</h2>
                    <p>{{ $posko?->kode_posko ?? '-' }} · {{ $posko?->kecamatan ?? '-' }}</p>
                </div>
                <span class="rl-posko-operational-status">{{ ucfirst(str_replace('_', ' ', $posko?->status_operasional ?? 'belum ada status')) }}</span>
            </div>

            <div class="rl-posko-metric-grid">
                <article class="rl-posko-metric-card">
                    <span>Pengungsi Terdaftar</span>
                    <strong>{{ number_format($rekapPengungsi['total']) }}</strong>
                    <small>Orang di Posko ini</small>
                </article>
                <article class="rl-posko-metric-card">
                    <span>Kapasitas Terpakai</span>
                    <strong>{{ $posko && $posko->kapasitas_maks > 0 ? number_format(($rekapPengungsi['total'] / $posko->kapasitas_maks) * 100, 1) : '0' }}%</strong>
                    <small>{{ number_format($rekapPengungsi['total']) }} dari {{ number_format($posko?->kapasitas_maks ?? 0) }} orang</small>
                    <div class="rl-posko-capacity-track"><span style="width: {{ $posko && $posko->kapasitas_maks > 0 ? min(100, ($rekapPengungsi['total'] / $posko->kapasitas_maks) * 100) : 0 }}%"></span></div>
                </article>
                <article class="rl-posko-metric-card">
                    <span>Total Unit Stok</span>
                    <strong>{{ number_format($rekapStok['total_unit']) }}</strong>
                    <small>{{ number_format($rekapStok['total_item']) }} jenis barang</small>
                </article>
                <article class="rl-posko-metric-card is-critical">
                    <span>Stok Kritis</span>
                    <strong>{{ number_format($rekapStok['kritis']) }}</strong>
                    <small>Jenis barang perlu ditangani</small>
                </article>
                <article class="rl-posko-metric-card is-warning">
                    <span>Permintaan Menunggu</span>
                    <strong>{{ number_format($rekapPermintaan['menunggu']) }}</strong>
                    <small>Dari {{ number_format($rekapPermintaan['total']) }} permintaan</small>
                </article>
            </div>
        </section>

        <section class="rl-posko-summary-grid">
            <article class="rl-posko-summary-card">
                <div class="rl-posko-card-heading">
                    <div><h2>Kelompok Rentan</h2><p>Pengungsi terdaftar di Posko ini</p></div>
                    <a href="{{ route('posko.pengungsi.index') }}">Data pengungsi</a>
                </div>
                <div class="rl-posko-vulnerable-list">
                    <div><span>Balita</span><strong>{{ number_format($rekapPengungsi['balita']) }}</strong></div>
                    <div><span>Lansia</span><strong>{{ number_format($rekapPengungsi['lansia']) }}</strong></div>
                    <div><span>Ibu hamil</span><strong>{{ number_format($rekapPengungsi['ibu_hamil']) }}</strong></div>
                </div>
            </article>

            <article class="rl-posko-summary-card">
                <div class="rl-posko-card-heading">
                    <div><h2>Kondisi Stok</h2><p>Status persediaan yang tercatat</p></div>
                    <a href="{{ route('posko.stok.index') }}">Kelola stok</a>
                </div>
                <div class="rl-posko-stock-status">
                    <div class="is-safe"><span>Aman</span><strong>{{ number_format($rekapStok['aman']) }}</strong></div>
                    <div class="is-low"><span>Menipis</span><strong>{{ number_format($rekapStok['menipis']) }}</strong></div>
                    <div class="is-critical"><span>Kritis</span><strong>{{ number_format($rekapStok['kritis']) }}</strong></div>
                </div>
                @if ($stokTerbaru->isNotEmpty())
                    <div class="rl-posko-mini-list">
                        @foreach ($stokTerbaru as $stok)
                            <div>
                                <span>{{ $stok->item?->nama_barang ?? 'Barang tidak tersedia' }}</span>
                                <strong>{{ number_format($stok->jumlah_tersedia) }} {{ $stok->item?->satuan }}</strong>
                                <small class="status-{{ $stok->status_stok }}">{{ ucfirst($stok->status_stok) }}</small>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="rl-posko-empty-note">Belum ada data stok untuk Posko ini.</p>
                @endif
            </article>
        </section>

        <section class="rl-posko-summary-card">
            <div class="rl-posko-card-heading">
                <div><h2>Permintaan Logistik</h2><p>Ringkasan pengajuan suplai Posko kepada BPBD</p></div>
                <a href="{{ route('posko.request-logistik.index') }}">Buka permintaan logistik</a>
            </div>
            <div class="rl-posko-request-counts">
                <div><span>Menunggu</span><strong>{{ number_format($rekapPermintaan['menunggu']) }}</strong></div>
                <div><span>Diproses</span><strong>{{ number_format($rekapPermintaan['diproses']) }}</strong></div>
                <div><span>Dipenuhi</span><strong>{{ number_format($rekapPermintaan['dipenuhi']) }}</strong></div>
                <div><span>Ditolak</span><strong>{{ number_format($rekapPermintaan['ditolak']) }}</strong></div>
            </div>
            <div class="rl-posko-request-list">
                @forelse ($permintaanTerbaru as $permintaan)
                    <div class="rl-posko-request-row">
                        <div>
                            <strong>{{ $permintaan->kode_request }}</strong>
                            <span>{{ $permintaan->item?->nama_barang ?? 'Barang tidak tersedia' }} · {{ number_format($permintaan->jumlah_diminta) }} unit</span>
                            <small>{{ $permintaan->created_at?->format('d/m/Y H:i') }} · Urgensi {{ ucfirst($permintaan->tingkat_urgensi) }}</small>
                        </div>
                        <span class="rl-posko-request-badge status-{{ $permintaan->status }}">{{ ucfirst(str_replace('_', ' ', $permintaan->status)) }}</span>
                    </div>
                @empty
                    <p class="rl-posko-empty-note">Belum ada permintaan logistik yang diajukan.</p>
                @endforelse
            </div>
        </section>
    @endif



        @if (auth()->user()->id_posko === null)
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-5">
                <h2 class="font-semibold text-amber-900">Belum ditugaskan ke posko</h2>
                <p class="mt-1 text-sm text-amber-800">Ajukan Posko baru atau tunggu pemeriksaan pengajuan Anda oleh Super Admin. Fitur operasional akan tersedia setelah pengajuan disetujui.</p>
                <a href="{{ route('posko.pengajuan.create') }}" class="mt-3 inline-flex rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">Ajukan Posko</a>
            </div>
        @endif

        @if (auth()->user()->id_posko !== null)
        <section class="mt-6 rounded-xl border border-orange-200 bg-orange-50 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-semibold text-orange-950">Laporan Warga Masuk</h2>
                    <p class="mt-1 text-sm text-orange-900">Laporan yang diarahkan ke Posko Anda.</p>
                </div>
                <span class="rounded-full bg-white px-3 py-1 text-sm font-semibold text-orange-800">
                    {{ $jumlahLaporanBaru }} laporan baru
                </span>
            </div>

            @php
                $laporanDenganKoordinat = $laporanTerbaru->filter(function ($laporan) {
                    return $laporan->latitude !== null
                        && $laporan->longitude !== null
                        && is_numeric($laporan->latitude)
                        && is_numeric($laporan->longitude)
                        && (float) $laporan->latitude >= -90
                        && (float) $laporan->latitude <= 90
                        && (float) $laporan->longitude >= -180
                        && (float) $laporan->longitude <= 180;
                });

                $dataPetaLaporan = $laporanDenganKoordinat->map(function ($laporan) {
                    return [
                        'latitude' => (float) $laporan->latitude,
                        'longitude' => (float) $laporan->longitude,
                        'code' => $laporan->kode_laporan,
                        'location' => $laporan->lokasi_detail,
                        'status' => str_replace('_', ' ', $laporan->status_laporan),
                    ];
                })->values();
            @endphp
            @if ($laporanDenganKoordinat->isNotEmpty())
                <div class="mt-4">
                    <h3 class="mb-2 text-sm font-semibold text-slate-800">Peta lokasi laporan terbaru</h3>
                    <div id="posko-report-map" class="h-72 w-full rounded-lg border border-orange-100" role="region" aria-label="Peta lokasi laporan warga"></div>
                    <p class="mt-2 text-xs text-slate-600">Peta menampilkan titik lokasi dari laporan terbaru yang memiliki koordinat. Data kontak dan foto pelapor tidak ditampilkan.</p>
                </div>
            @else
                <p class="mt-4 rounded-lg bg-white p-3 text-xs text-slate-500">Belum ada koordinat valid pada lima laporan terbaru.</p>
            @endif

            <div class="mt-4 divide-y divide-orange-100 rounded-lg border border-orange-100 bg-white">
                @forelse ($laporanTerbaru as $laporan)
                    <div class="flex flex-wrap items-center justify-between gap-3 p-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-800">{{ $laporan->kode_laporan }}</p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ ucfirst(str_replace('_', ' ', $laporan->kategori_pelapor)) }}
                                · {{ $laporan->created_at?->format('d/m/Y H:i') }}
                            </p>
                            @if ($laporan->lokasi_detail)
                                <p class="mt-1 text-xs text-slate-600">Lokasi: {{ $laporan->lokasi_detail }}</p>
                            @endif
                        </div>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                            {{ ucfirst(str_replace('_', ' ', $laporan->status_laporan)) }}
                        </span>
                    </div>
                @empty
                    <p class="p-4 text-sm text-slate-500">Belum ada laporan warga yang ditujukan ke Posko ini.</p>
                @endforelse
            </div>
            <p class="mt-3 text-xs text-orange-900">Dashboard hanya menampilkan kode, kategori pelapor, waktu, dan status. Data kontak serta foto pelapor tetap berada di panel Super Admin.</p>
        </section>

        <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-semibold">Status Piket dan Notifikasi WhatsApp</h2>
            <p class="mt-1 text-sm text-slate-600">Atur ketersediaan piket dan persetujuan menerima pemberitahuan laporan darurat dari RescuLuma.</p>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <span class="text-sm font-medium">Status piket:</span>
                @if (auth()->user()->is_on_duty)
                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">Sedang Piket</span>
                @else
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">Tidak Piket</span>
                @endif
                <form method="POST" action="{{ route('posko.status-piket') }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                        {{ auth()->user()->is_on_duty ? 'Akhiri Piket' : 'Mulai Piket' }}
                    </button>
                </form>
            </div>

            <form method="POST" action="{{ route('posko.notifikasi-whatsapp') }}" class="mt-5 border-t border-slate-100 pt-4">
                @csrf
                @method('PATCH')
                <input type="hidden" name="whatsapp_notifications_enabled" value="0">
                <label class="flex items-start gap-3 text-sm text-slate-700">
                    <input type="checkbox" name="whatsapp_notifications_enabled" value="1" @checked(auth()->user()->whatsapp_notifications_enabled) class="mt-1 rounded border-slate-300 text-green-600">
                    <span>Saya menyetujui RescuLuma mengirim pemberitahuan laporan darurat melalui WhatsApp ke nomor yang terdaftar pada akun saya selama saya bertugas.</span>
                </label>
                <p class="mt-2 text-xs text-slate-500">Nomor WhatsApp: {{ auth()->user()->nomor_telepon ?: 'Belum diisi pada akun' }}</p>
                <button type="submit" class="mt-3 rounded-lg bg-green-700 px-4 py-2 text-sm font-semibold text-white hover:bg-green-800">Simpan Persetujuan WhatsApp</button>
            </form>
        </section>

        <section class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-5">
            <h2 class="font-semibold">Status Operasional Posko</h2>
            <p class="mt-1 text-sm text-slate-600">Perbarui kondisi Posko agar dapat dipantau oleh BPBD.</p>
            <form method="POST" action="{{ route('posko.status-operasional', auth()->user()->id_posko) }}" class="mt-3 flex flex-wrap items-end gap-3">
                @csrf
                @method('PATCH')
                <div>
                    <label for="status_operasional" class="mb-1 block text-sm font-medium">Status</label>
                    <select id="status_operasional" name="status_operasional" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (['aktif' => 'Aktif', 'butuh_bantuan' => 'Butuh Bantuan', 'tidak_aktif' => 'Tidak Aktif'] as $value => $label)
                            <option value="{{ $value }}" @selected(auth()->user()->posko?->status_operasional === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">Simpan Status</button>
            </form>
        </section>
        @endif
    
</div>
@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const element = document.getElementById('posko-report-map');
            if (!element) return;
            if (typeof L === 'undefined') {
                element.textContent = 'Peta gagal dimuat. Periksa koneksi internet lalu muat ulang halaman.';
                return;
            }

            const reports = @json($dataPetaLaporan);

            const map = L.map(element, { scrollWheelZoom: false }).setView(
                [reports[0].latitude, reports[0].longitude], 12
            );
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
            }).addTo(map);

            const bounds = [];
            reports.forEach(function (report) {
                const point = [report.latitude, report.longitude];
                bounds.push(point);
                const popup = document.createElement('div');
                const title = document.createElement('strong');
                title.textContent = report.code;
                popup.appendChild(title);
                const detail = document.createElement('p');
                detail.textContent = (report.location || 'Lokasi tidak dirinci') + ' · Status: ' + report.status;
                popup.appendChild(detail);
                L.marker(point).addTo(map).bindPopup(popup);
            });

            if (bounds.length > 1) map.fitBounds(bounds, { padding: [24, 24], maxZoom: 14 });
            window.setTimeout(function () { map.invalidateSize(); }, 100);
        });
    </script>
@endpush

@endsection
