@extends('layouts.public')

@section('title', 'Laporan Warga')
@section('body-class', 'rl-report-page')

@section('content')
    <section class="rl-report-hero">
        <div class="rl-report-hero-inner">
            <a href="{{ route('home') }}" class="rl-report-back">← Kembali ke Beranda</a>
            <span class="rl-report-eyebrow">LAYANAN PUBLIK RESCULUMA</span>
            <h1>Sampaikan <em>Laporan Warga</em></h1>
            <p>Bantu petugas memahami kondisi di sekitar Anda. Sampaikan informasi kejadian dan tandai lokasi agar laporan dapat diteruskan ke Posko terdekat.</p>
        </div>
        <div class="rl-report-hero-mark" aria-hidden="true">RL</div>
    </section>

    <section class="rl-report-content">
        @if ($bencanas->isEmpty())
            <div class="rl-report-notice is-warning">
                Saat ini belum ada data bencana aktif sehingga laporan belum dapat dikirim melalui formulir ini.
            </div>
        @else
            @if (session('status'))
                <div class="rl-report-notice is-success" role="status">
                    <strong>Laporan berhasil dikirim</strong>
                    <p>{{ session('status') }}</p>
                    @if (session('kode_laporan'))
                        <div class="rl-report-code">
                            <span>Kode laporan Anda</span>
                            <strong>{{ session('kode_laporan') }}</strong>
                        </div>
                        <p class="rl-report-hint">Simpan kode ini untuk referensi jika Anda perlu menanyakan laporan.</p>
                    @endif
                </div>
            @endif

            <form method="POST" action="{{ route('laporan-warga.store') }}" enctype="multipart/form-data" class="rl-report-form" data-offline-report-form>
                @csrf
                <input type="hidden" name="client_submission_id" value="">
                <div class="rl-report-form-heading">
                    <div>
                        <span class="rl-report-kicker">FORMULIR PELAPORAN</span>
                        <h2>Detail laporan</h2>
                    </div>
                    <span class="rl-report-required">* Wajib diisi</span>
                </div>

                <div class="rl-report-field">
                    <label for="id_bencana">Bencana terkait <span>*</span></label>
                    <select id="id_bencana" name="id_bencana" required>
                        <option value="">Pilih bencana</option>
                        @foreach ($bencanas as $bencana)
                            <option value="{{ $bencana->id }}" @selected(old('id_bencana') == $bencana->id)>{{ $bencana->nama_bencana }}</option>
                        @endforeach
                    </select>
                    @error('id_bencana')<small class="rl-report-error">{{ $message }}</small>@enderror
                </div>

                <div class="rl-report-field-grid">
                    <div class="rl-report-field">
                        <label for="nama_pelapor">Nama pelapor <span>*</span></label>
                        <input id="nama_pelapor" name="nama_pelapor" value="{{ old('nama_pelapor') }}" required maxlength="255" autocomplete="name" placeholder="Masukkan nama Anda">
                        @error('nama_pelapor')<small class="rl-report-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="rl-report-field">
                        <label for="no_whatsapp_pelapor">Nomor WhatsApp <span>*</span></label>
                        <input id="no_whatsapp_pelapor" name="no_whatsapp_pelapor" value="{{ old('no_whatsapp_pelapor') }}" required maxlength="20" inputmode="tel" autocomplete="tel" placeholder="Contoh: 081234567890">
                        @error('no_whatsapp_pelapor')<small class="rl-report-error">{{ $message }}</small>@enderror
                    </div>
                </div>

                <div class="rl-report-field">
                    <label for="kategori_pelapor">Kategori pelapor <span>*</span></label>
                    <select id="kategori_pelapor" name="kategori_pelapor" required>
                        <option value="publik" @selected(old('kategori_pelapor', 'publik') === 'publik')>Masyarakat umum</option>
                        <option value="relawan" @selected(old('kategori_pelapor') === 'relawan')>Relawan</option>
                        <option value="petugas_posko" @selected(old('kategori_pelapor') === 'petugas_posko')>Petugas Posko</option>
                        <option value="lainnya" @selected(old('kategori_pelapor') === 'lainnya')>Lainnya</option>
                    </select>
                    @error('kategori_pelapor')<small class="rl-report-error">{{ $message }}</small>@enderror
                </div>

                <div class="rl-report-field">
                    <label for="deskripsi_kejadian">Deskripsi kejadian atau kebutuhan <span>*</span></label>
                    <textarea id="deskripsi_kejadian" name="deskripsi_kejadian" rows="5" required minlength="10" maxlength="5000" placeholder="Jelaskan kondisi, kebutuhan, atau kejadian yang perlu diketahui petugas.">{{ old('deskripsi_kejadian') }}</textarea>
                    <div class="rl-report-field-foot"><small>Minimal 10 karakter.</small><small><span id="rl-description-count">{{ mb_strlen(old('deskripsi_kejadian', '')) }}</span>/5000</small></div>
                    @error('deskripsi_kejadian')<small class="rl-report-error">{{ $message }}</small>@enderror
                </div>

                <div class="rl-report-divider"></div>

                <div class="rl-report-form-heading">
                    <div>
                        <span class="rl-report-kicker">TITIK KEJADIAN</span>
                        <h2>Lokasi laporan</h2>
                        <p>Pilih titik pada peta atau isi koordinat secara manual.</p>
                    </div>
                </div>

                <div class="rl-report-field">
                    <label for="lokasi_detail">Alamat atau keterangan lokasi <span>*</span></label>
                    <input id="lokasi_detail" name="lokasi_detail" value="{{ old('lokasi_detail') }}" required maxlength="255" placeholder="Dusun, desa, kecamatan, atau patokan lokasi">
                    @error('lokasi_detail')<small class="rl-report-error">{{ $message }}</small>@enderror
                </div>

                <div class="rl-report-map-tools">
                    <span>Klik peta untuk menentukan titik laporan.</span>
                    <button type="button" id="rl-use-location" class="rl-report-location-button">Gunakan lokasi saya</button>
                </div>
                <div id="rl-report-map" role="region" aria-label="Peta untuk memilih lokasi laporan"></div>
                <p id="rl-map-feedback" class="rl-report-map-feedback" aria-live="polite">Belum ada titik yang dipilih. Anda juga dapat mengisi koordinat di bawah.</p>

                <div class="rl-report-field-grid">
                    <div class="rl-report-field">
                        <label for="latitude">Latitude <span>*</span></label>
                        <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude') }}" required placeholder="-8.1542100">
                        @error('latitude')<small class="rl-report-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="rl-report-field">
                        <label for="longitude">Longitude <span>*</span></label>
                        <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude') }}" required placeholder="113.0215400">
                        @error('longitude')<small class="rl-report-error">{{ $message }}</small>@enderror
                    </div>
                </div>

                <div class="rl-report-divider"></div>

                <div class="rl-report-field">
                    <label for="foto_bukti">Foto pendukung <span class="rl-report-optional">Opsional</span></label>
                    <input id="foto_bukti" name="foto_bukti" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                    <small class="rl-report-field-help">Format JPG, PNG, atau WEBP. Ukuran maksimal 5 MB.</small>
                    @error('foto_bukti')<small class="rl-report-error">{{ $message }}</small>@enderror
                </div>

                <div class="rl-report-offline-tools">
                    <button type="button" id="rl-install-app" class="rl-report-location-button" hidden>Pasang aplikasi RescuLuma</button>
                    <p id="rl-offline-status" role="status" aria-live="polite">Laporan yang dikirim saat offline akan disimpan di perangkat ini.</p>
                    <small id="rl-pending-count"></small>
                </div>

                <div class="rl-report-submit-area">
                    <p>Pastikan informasi dan titik lokasi sudah sesuai sebelum mengirim laporan.</p>
                    <button type="submit" class="rl-report-submit">Kirim Laporan</button>
                </div>
            </form>
        @endif
    </section>
@endsection

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        (() => {
            const mapElement = document.getElementById('rl-report-map');
            if (!mapElement || typeof L === 'undefined') return;

            const latitudeInput = document.getElementById('latitude');
            const longitudeInput = document.getElementById('longitude');
            const feedback = document.getElementById('rl-map-feedback');
            const locationButton = document.getElementById('rl-use-location');
            const defaultCenter = [-8.1077172, 112.9224087];
            const hasOldCoordinates = latitudeInput.value !== '' && longitudeInput.value !== '';
            const initialCenter = hasOldCoordinates
                ? [Number(latitudeInput.value), Number(longitudeInput.value)]
                : defaultCenter;

            const map = L.map(mapElement).setView(initialCenter, hasOldCoordinates ? 15 : 9);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
            }).addTo(map);

            let marker = null;
            const updatePoint = (lat, lng, moveMap = false) => {
                latitudeInput.value = Number(lat).toFixed(7);
                longitudeInput.value = Number(lng).toFixed(7);
                if (!marker) {
                    marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                    marker.on('dragend', () => {
                        const point = marker.getLatLng();
                        updatePoint(point.lat, point.lng);
                    });
                } else {
                    marker.setLatLng([lat, lng]);
                }
                feedback.textContent = 'Titik terpilih: ' + Number(lat).toFixed(6) + ', ' + Number(lng).toFixed(6);
                if (moveMap) map.setView([lat, lng], 15);
            };

            if (hasOldCoordinates && Number.isFinite(initialCenter[0]) && Number.isFinite(initialCenter[1])) {
                updatePoint(initialCenter[0], initialCenter[1]);
            } else {
                feedback.textContent = 'Peta berpusat di sekitar Gunung Semeru. Klik lokasi kejadian untuk memasang penanda.';
            }

            map.on('click', (event) => updatePoint(event.latlng.lat, event.latlng.lng));
            const syncFromInputs = () => {
                const lat = Number(latitudeInput.value);
                const lng = Number(longitudeInput.value);
                if (latitudeInput.value !== '' && longitudeInput.value !== '' &&
                    Number.isFinite(lat) && Number.isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                    updatePoint(lat, lng);
                }
            };
            latitudeInput.addEventListener('change', syncFromInputs);
            longitudeInput.addEventListener('change', syncFromInputs);

            locationButton?.addEventListener('click', () => {
                if (!navigator.geolocation) {
                    feedback.textContent = 'Peramban tidak mendukung akses lokasi. Silakan pilih titik pada peta.';
                    return;
                }
                locationButton.disabled = true;
                locationButton.textContent = 'Mencari lokasi...';
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        updatePoint(position.coords.latitude, position.coords.longitude, true);
                        locationButton.disabled = false;
                        locationButton.textContent = 'Gunakan lokasi saya';
                    },
                    () => {
                        feedback.textContent = 'Lokasi tidak dapat diakses. Periksa izin lokasi atau pilih titik pada peta.';
                        locationButton.disabled = false;
                        locationButton.textContent = 'Gunakan lokasi saya';
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
                );
            });

            const description = document.getElementById('deskripsi_kejadian');
            const count = document.getElementById('rl-description-count');
            description?.addEventListener('input', () => {
                count.textContent = description.value.length;
            });
            setTimeout(() => map.invalidateSize(), 100);
        })();
    </script>
@endpush
