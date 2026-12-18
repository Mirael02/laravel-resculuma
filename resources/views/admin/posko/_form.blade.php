@php
    $value = fn ($field, $default = '') => old($field, $posko?->{$field} ?? $default);
@endphp
<div class="grid gap-4 md:grid-cols-2">
    <div class="md:col-span-2">
        <label for="id_bencana" class="mb-1 block text-sm font-medium">Bencana</label>
        <select id="id_bencana" name="id_bencana" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Pilih bencana</option>
            @foreach ($daftarBencana as $bencana)
                <option value="{{ $bencana->id }}" @selected((string) $value('id_bencana') === (string) $bencana->id)>{{ $bencana->nama_bencana }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="kode_posko" class="mb-1 block text-sm font-medium">Kode Posko</label>
        <input id="kode_posko" name="kode_posko" value="{{ $value('kode_posko') }}" required maxlength="50" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label for="nama_posko" class="mb-1 block text-sm font-medium">Nama Posko</label>
        <input id="nama_posko" name="nama_posko" value="{{ $value('nama_posko') }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label for="jenis_posko" class="mb-1 block text-sm font-medium">Jenis Posko</label>
        <select id="jenis_posko" name="jenis_posko" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @foreach (['utama' => 'Utama', 'pengungsian' => 'Pengungsian', 'kesehatan' => 'Kesehatan', 'logistik' => 'Logistik'] as $key => $label)
                <option value="{{ $key }}" @selected($value('jenis_posko', 'utama') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="kecamatan" class="mb-1 block text-sm font-medium">Kecamatan</label>
        <input id="kecamatan" name="kecamatan" value="{{ $value('kecamatan') }}" required maxlength="100" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label for="desa" class="mb-1 block text-sm font-medium">Desa</label>
        <input id="desa" name="desa" value="{{ $value('desa') }}" required maxlength="100" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div class="md:col-span-2">
        <label for="alamat_lengkap" class="mb-1 block text-sm font-medium">Alamat Lengkap</label>
        <textarea id="alamat_lengkap" name="alamat_lengkap" rows="3" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $value('alamat_lengkap') }}</textarea>
    </div>
    <div>
        <label for="latitude" class="mb-1 block text-sm font-medium">Latitude</label>
        <input id="latitude" name="latitude" type="number" step="0.0000001" min="-90" max="90" value="{{ $value('latitude') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label for="longitude" class="mb-1 block text-sm font-medium">Longitude</label>
        <input id="longitude" name="longitude" type="number" step="0.0000001" min="-180" max="180" value="{{ $value('longitude') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label for="kapasitas_maks" class="mb-1 block text-sm font-medium">Kapasitas Maksimal</label>
        <input id="kapasitas_maks" name="kapasitas_maks" type="number" min="1" value="{{ $value('kapasitas_maks', 100) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label for="status_operasional" class="mb-1 block text-sm font-medium">Status Operasional</label>
        <select id="status_operasional" name="status_operasional" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @foreach (['aktif' => 'Aktif', 'butuh_bantuan' => 'Butuh Bantuan', 'tidak_aktif' => 'Tidak Aktif'] as $key => $label)
                <option value="{{ $key }}" @selected($value('status_operasional', 'aktif') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="nama_koordinator" class="mb-1 block text-sm font-medium">Nama Koordinator</label>
        <input id="nama_koordinator" name="nama_koordinator" value="{{ $value('nama_koordinator') }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label for="no_hp_koordinator" class="mb-1 block text-sm font-medium">Nomor HP Koordinator</label>
        <input id="no_hp_koordinator" name="no_hp_koordinator" value="{{ $value('no_hp_koordinator') }}" required maxlength="20" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
</div>
