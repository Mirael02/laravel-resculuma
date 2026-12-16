<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Laporan Warga — RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
</head>
<body class="min-h-screen bg-slate-50 p-5 text-slate-800 md:p-8">
    <main class="mx-auto max-w-7xl space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5">
            <div>
                <a href="{{ route('admin.dashboard') }}" class="text-sm font-semibold text-orange-700 hover:underline">Kembali ke Dashboard</a>
                <h1 class="mt-2 text-xl font-bold">Verifikasi Laporan Warga</h1>
                <p class="mt-1 text-sm text-slate-600">Data pelapor hanya dapat dilihat oleh Super Admin.</p>
            </div>
            <form method="GET" class="flex flex-wrap gap-2">
                <input name="search" value="{{ request('search') }}" placeholder="Kode, nama, atau lokasi" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua status</option>
                    @foreach (['terkirim' => 'Terkirim', 'diverifikasi' => 'Diverifikasi', 'ditindaklanjuti' => 'Ditindaklanjuti', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white">Cari</button>
            </form>
        </header>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>
        @endif

        <section class="grid grid-cols-2 gap-3 md:grid-cols-5">
            @foreach ($ringkasanStatus as $ringkasan)
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs text-slate-500">{{ $ringkasan['label'] }}</p>
                    <p class="mt-1 text-2xl font-bold text-slate-800">{{ $ringkasan['total'] }}</p>
                </div>
            @endforeach
        </section>

        <section class="space-y-4">
            @forelse ($laporans as $laporan)
                <article class="rounded-xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="font-bold">{{ $laporan->kode_laporan }} · {{ $laporan->nama_pelapor }}</h2>
                            <p class="mt-1 text-xs text-slate-500">{{ $laporan->created_at?->format('d/m/Y H:i') }} · {{ $laporan->bencana?->nama_bencana }}</p>
                        </div>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold">{{ ucfirst(str_replace('_', ' ', $laporan->status_laporan)) }}</span>
                    </div>
                    <div class="mt-4 grid gap-3 text-sm md:grid-cols-2">
                        <p><strong>Kontak:</strong> {{ $laporan->no_whatsapp_pelapor }}</p>
                        <p><strong>Kategori:</strong> {{ ucfirst(str_replace('_', ' ', $laporan->kategori_pelapor)) }}</p>
                        <p class="md:col-span-2"><strong>Lokasi:</strong> {{ $laporan->lokasi_detail }} ({{ $laporan->latitude }}, {{ $laporan->longitude }})</p>
                        <p class="md:col-span-2 whitespace-pre-line">{{ $laporan->deskripsi_kejadian }}</p>
                        <div>
    <p><strong>Posko tujuan:</strong> {{ $laporan->posko?->nama_posko ?? 'Belum ditugaskan' }}</p>
    @if (! $laporan->id_posko)
        <form method="POST" action="{{ route('admin.laporan-warga.penugasan', $laporan) }}" class="mt-2 flex flex-wrap gap-2">
            @csrf
            @method('PATCH')
            <select name="id_posko" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Pilih Posko tujuan</option>
                @foreach ($daftarPosko as $poskoTujuan)
                    <option value="{{ $poskoTujuan->id }}">{{ $poskoTujuan->nama_posko }} — {{ ucfirst(str_replace('_', ' ', $poskoTujuan->status_operasional)) }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-orange-600 px-3 py-2 text-sm font-semibold text-white hover:bg-orange-700" @disabled($daftarPosko->isEmpty())>Tugaskan ke Posko</button>
        </form>
        @if ($daftarPosko->isEmpty())
            <p class="mt-1 text-xs text-amber-700">Belum ada Posko yang disetujui untuk dipilih.</p>
        @endif
    @endif
</div>
                        <p><strong>Petugas verifikasi:</strong> {{ $laporan->verifier?->nama ?? 'Belum diverifikasi' }}</p>
                    </div>

                    <div class="mt-4">
                        <p class="mb-2 text-sm font-semibold text-slate-700">Titik kejadian pada peta</p>
                        @if ($laporan->latitude !== null && $laporan->longitude !== null)
                            <div id="report-map-{{ $laporan->id }}" class="rl-admin-report-detail-map" data-lat="{{ $laporan->latitude }}" data-lng="{{ $laporan->longitude }}" role="region" aria-label="Lokasi laporan {{ $laporan->kode_laporan }}"></div>
                        @else
                            <p class="rounded-lg bg-amber-50 p-3 text-xs text-amber-800">Koordinat lokasi belum tersedia untuk laporan ini.</p>
                        @endif
                    </div>\n                    <div class="mt-4 rounded-lg bg-slate-50 p-3">
                        <p class="text-sm font-semibold">Riwayat Notifikasi WhatsApp</p>
                        @forelse ($laporan->notificationLogs->sortByDesc('created_at') as $notification)
                            <div class="mt-3 border-t border-slate-200 pt-3 first:border-0 first:pt-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-xs font-semibold text-slate-700">
                                        {{ $notification->user?->nama ?? $notification->recipient_phone }}
                                    </p>
                                    <span class="rounded-full bg-slate-200 px-2 py-1 text-xs font-semibold text-slate-700">
                                        {{ $notification->status_label }}
                                    </span>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">
                                    Dibuat: {{ $notification->created_at?->format('d/m/Y H:i') ?? '—' }}
                                    @if ($notification->accepted_at)
                                        · Diterima penyedia: {{ $notification->accepted_at->format('d/m/Y H:i') }}
                                    @endif
                                    @if ($notification->delivered_at)
                                        · Terkirim: {{ $notification->delivered_at->format('d/m/Y H:i') }}
                                    @endif
                                    @if ($notification->read_at)
                                        · Dibaca: {{ $notification->read_at->format('d/m/Y H:i') }}
                                    @endif
                                </p>
                                @if ($notification->provider_message_id)
                                    <p class="mt-1 break-all text-xs text-slate-500">ID penyedia: {{ $notification->provider_message_id }}</p>
                                @endif
                                @if ($notification->error_code || $notification->error_message)
                                    <p class="mt-1 text-xs text-red-700">
                                        {{ $notification->error_code ? 'Kode: '.$notification->error_code.' — ' : '' }}{{ $notification->error_message }}
                                    </p>
                                @endif
                            </div>
                        @empty
                            <p class="mt-1 text-xs text-slate-500">Belum ada notifikasi yang dijadwalkan.</p>
                        @endforelse
                    </div>
                    @if ($laporan->foto_bukti)
                        <a href="{{ route('admin.laporan-warga.foto', $laporan) }}" class="mt-3 inline-block text-sm font-semibold text-orange-700 hover:underline">Unduh foto pendukung</a>
                    @endif
                    @if ($laporan->catatan_petugas)
                        <div class="mt-4 rounded-lg border border-blue-100 bg-blue-50 p-3">
                            <p class="text-xs font-semibold text-blue-900">Catatan tindak lanjut</p>
                            <p class="mt-1 whitespace-pre-line text-sm text-blue-900">{{ $laporan->catatan_petugas }}</p>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('admin.laporan-warga.status', $laporan) }}" class="mt-5 grid gap-3 border-t border-slate-100 pt-4 md:grid-cols-[1fr_2fr_auto]">
                        @csrf
                        @method('PATCH')
                        <select name="status_laporan" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach (['diverifikasi' => 'Diverifikasi', 'ditindaklanjuti' => 'Ditindaklanjuti', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'] as $value => $label)
                                <option value="{{ $value }}" @selected($laporan->status_laporan === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <input name="catatan_petugas" value="{{ $laporan->catatan_petugas }}" placeholder="Catatan tindak lanjut (opsional)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <button class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">Simpan Status</button>
                    </form>
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Belum ada laporan warga.</div>
            @endforelse
        </section>
        {{ $laporans->links() }}
    </main>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.rl-admin-report-detail-map').forEach(function (element) {
                const latitude = Number(element.dataset.lat);
                const longitude = Number(element.dataset.lng);

                if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) {
                    element.textContent = 'Koordinat laporan tidak valid.';
                    return;
                }

                if (typeof L === 'undefined') {
                    element.textContent = 'Peta gagal dimuat. Periksa koneksi internet lalu muat ulang halaman.';
                    return;
                }

                const map = L.map(element, {
                    scrollWheelZoom: false,
                    zoomControl: true
                }).setView([latitude, longitude], 15);

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                }).addTo(map);

                L.marker([latitude, longitude]).addTo(map)
                    .bindPopup('Lokasi laporan warga')
                    .openPopup();

                window.setTimeout(function () {
                    map.invalidateSize();
                }, 100);
            });
        });
    </script>
</body>
</html>
