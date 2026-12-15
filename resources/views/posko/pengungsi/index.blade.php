<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pengungsi — RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-50 min-h-screen p-6 md:p-8 text-slate-800">
    <div class="max-w-7xl mx-auto space-y-6">
        <div
            class="bg-white p-6 rounded-xl shadow-sm border border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span
                        class="text-xs font-semibold uppercase tracking-wider bg-blue-100 text-blue-700 px-2.5 py-1 rounded">Admin
                        Posko</span>
                    <a href="{{ route('posko.dashboard') }}" class="text-xs text-slate-500 hover:text-orange-600">&larr;
                        Dashboard Posko</a>
                </div>
                <h1 class="text-xl font-bold mt-2">Manajemen Data Pengungsi</h1>
                <p class="text-sm text-slate-500">{{ auth()->user()->posko?->nama_posko ?? 'Posko Belum Ditugaskan' }} —
                    pencatatan dan pemutakhiran data pengungsi di Posko Anda.</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-sm rounded-lg transition">Logout</button>
            </form>
        </div>

        <div id="pengungsi-status" role="status" aria-live="polite"
            class="hidden p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
            {{ session('status') }}
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif


        <form method="GET" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Tanggal mulai</label>
                <input type="date" name="tanggal_mulai" class="rounded-lg border-slate-300 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Tanggal akhir</label>
                <input type="date" name="tanggal_akhir" class="rounded-lg border-slate-300 text-sm">
            </div>
            <button type="submit" formaction="{{ route('posko.export.rekapitulasi.excel') }}"
                class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Unduh Excel</button>
            <button type="submit" formaction="{{ route('posko.export.rekapitulasi.pdf') }}"
                class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white">Unduh PDF</button>
            <p class="w-full text-xs text-slate-500">Rekap mencakup persediaan saat ini, transaksi pada periode terpilih, dan ringkasan pengungsi tanpa identitas pribadi.</p>
        </form>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="bg-white p-4 rounded-xl border">
                <p class="text-xs text-slate-500">Pengungsi Aktif</p>
                <p class="text-2xl font-bold">{{ $statistik['total'] }}</p>
            </div>
            <div class="bg-white p-4 rounded-xl border">
                <p class="text-xs text-slate-500">Balita</p>
                <p class="text-2xl font-bold">{{ $statistik['balita'] }}</p>
            </div>
            <div class="bg-white p-4 rounded-xl border">
                <p class="text-xs text-slate-500">Lansia</p>
                <p class="text-2xl font-bold">{{ $statistik['lansia'] }}</p>
            </div>
            <div class="bg-white p-4 rounded-xl border">
                <p class="text-xs text-slate-500">Kelompok Rentan Lainnya</p>
                <p class="text-[11px] text-slate-400">Ibu hamil, menyusui, disabilitas</p>
                <p class="text-2xl font-bold">{{ $statistik['kondisi_lain'] }}</p>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
            <h2 class="text-base font-bold mb-4">Tambah Data Pengungsi</h2>
            <form method="POST" action="{{ route('posko.pengungsi.store') }}"
                class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @csrf
                <div>
                    <label for="nik" class="block text-xs font-semibold text-slate-700 mb-1">NIK *</label>
                    <input id="nik" name="nik" value="{{ old('nik') }}" inputmode="numeric" maxlength="16" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="nama_lengkap" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap
                        *</label>
                    <input id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required
                        maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="jenis_kelamin" class="block text-xs font-semibold text-slate-700 mb-1">Jenis Kelamin
                        *</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="">— Pilih —</option>
                        <option value="laki_laki" @selected(old('jenis_kelamin') === 'laki_laki')>Laki-laki</option>
                        <option value="perempuan" @selected(old('jenis_kelamin') === 'perempuan')>Perempuan</option>
                    </select>
                </div>
                <div>
                    <label for="usia" class="block text-xs font-semibold text-slate-700 mb-1">Usia (tahun) *</label>
                    <input id="usia" type="number" name="usia" min="0" max="130" value="{{ old('usia') }}" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="desa_asal" class="block text-xs font-semibold text-slate-700 mb-1">Desa Asal *</label>
                    <input id="desa_asal" name="desa_asal" value="{{ old('desa_asal') }}" maxlength="100" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="kecamatan_asal" class="block text-xs font-semibold text-slate-700 mb-1">Kecamatan Asal
                        *</label>
                    <input id="kecamatan_asal" name="kecamatan_asal" value="{{ old('kecamatan_asal') }}" maxlength="100"
                        required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <p class="block text-xs font-semibold text-slate-700 mb-2">Kategori Kelompok Rentan</p>
                    <p class="text-xs text-slate-500 mb-2">Balita (usia di bawah 5 tahun) dan lansia (usia 60 tahun ke
                        atas) ditentukan otomatis dari usia.</p>
                    <div class="flex flex-wrap gap-4 text-sm">
                        @foreach (['ibu_hamil' => 'Ibu hamil', 'ibu_menyusui' => 'Ibu menyusui', 'disabilitas' => 'Penyandang disabilitas'] as $value => $label)
                            <label class="inline-flex items-center gap-2"><input type="checkbox" name="kondisi[]"
                                    value="{{ $value }}" @checked(in_array($value, old('kondisi', [])))>
                                {{ $label }}</label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label for="tanggal_masuk" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Masuk
                        *</label>
                    <input id="tanggal_masuk" type="date" name="tanggal_masuk"
                        value="{{ old('tanggal_masuk', now()->toDateString()) }}" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-3">
                    <label for="kebutuhan_khusus" class="block text-xs font-semibold text-slate-700 mb-1">Kebutuhan
                        Khusus</label>
                    <textarea id="kebutuhan_khusus" name="kebutuhan_khusus" rows="2"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('kebutuhan_khusus') }}</textarea>
                </div>
                <div class="md:col-span-3 flex justify-end pt-2 border-t border-slate-100">
                    <button type="submit"
                        class="px-5 py-2.5 bg-orange-600 hover:bg-orange-700 text-white font-semibold text-sm rounded-lg transition">Simpan
                        Data Pengungsi</button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold">Daftar Pengungsi</h2>
                    <p class="text-xs text-slate-500 mt-1">Data yang ditampilkan hanya milik Posko tempat akun Anda ditugaskan.</p>
                </div>
                <span class="text-sm text-slate-500">Total pada halaman ini: {{ $daftarPengungsi->count() }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                            <th class="py-3 px-4">Identitas</th>
                            <th class="py-3 px-4">Asal</th>
                            <th class="py-3 px-4">Kategori Rentan</th>
                            <th class="py-3 px-4">Masa Tinggal</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarPengungsi as $pengungsi)
                            <tr id="pengungsi-{{ $pengungsi->id }}" class="align-top hover:bg-slate-50/70">
                                <td class="py-3.5 px-4 min-w-48">
                                    <p class="font-semibold" data-field="nama_lengkap">{{ $pengungsi->nama_lengkap }}</p>
                                    <p class="text-xs text-slate-500">NIK: {{ $pengungsi->nik }}</p>
                                    <p class="text-xs text-slate-500" data-field="usia">{{ $pengungsi->usia }} tahun · {{ $pengungsi->jenis_kelamin === 'perempuan' ? 'Perempuan' : 'Laki-laki' }}</p>
                                </td>
                                <td class="py-3.5 px-4">{{ $pengungsi->desa_asal }}, {{ $pengungsi->kecamatan_asal }}</td>
                                <td class="py-3.5 px-4 min-w-36" data-field="kelompok_rentan">
                                    {{ $pengungsi->kelompokRentan->pluck('nama')->join(', ') ?: 'Tidak ada' }}
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <p class="text-xs text-slate-600">Masuk: <span data-field="tanggal_masuk">{{ $pengungsi->tanggal_masuk?->format('d-m-Y') }}</span></p>
                                    <p class="text-xs text-slate-600">Keluar: <span data-field="tanggal_keluar">{{ $pengungsi->tanggal_keluar?->format('d-m-Y') ?? 'Belum keluar' }}</span></p>
                                </td>
                                <td class="py-3.5 px-4" data-field="status_pengungsi">{{ ucfirst(str_replace('_', ' ', $pengungsi->status_pengungsi)) }}</td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="flex flex-col items-start gap-2">
                                        <button type="button" data-toggle-panel="edit-panel-{{ $pengungsi->id }}" aria-expanded="false"
                                            aria-controls="edit-panel-{{ $pengungsi->id }}"
                                            class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                            Edit
                                        </button>
                                        @if ($pengungsi->status_pengungsi === 'terdaftar')
                                            <button type="button" data-toggle-panel="mutasi-panel-{{ $pengungsi->id }}" aria-expanded="false"
                                                aria-controls="mutasi-panel-{{ $pengungsi->id }}"
                                                class="rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                                                Pindahkan
                                            </button>
                                        @endif
                                    </div>
                                    <form method="POST" action="{{ route('posko.pengungsi.destroy', $pengungsi) }}"
                                        class="mt-2" onsubmit="return confirm('Hapus data pengungsi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                            <tr id="edit-panel-{{ $pengungsi->id }}" class="hidden bg-slate-50/80">
                                <td colspan="6" class="px-4 py-4">
                                    <form method="POST" action="{{ route('posko.pengungsi.update', $pengungsi) }}"
                                        class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-4 md:grid-cols-2 xl:grid-cols-3"
                                        data-async-update>
                                        @csrf
                                        @method('PUT')
                                        <div>
                                            <label class="mb-1 block text-xs font-semibold text-slate-700">Nama lengkap</label>
                                            <input type="text" name="nama_lengkap" value="{{ $pengungsi->nama_lengkap }}" required maxlength="255"
                                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-xs font-semibold text-slate-700">Usia (tahun)</label>
                                            <input type="number" name="usia" value="{{ $pengungsi->usia }}" min="0" max="130" required
                                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-xs font-semibold text-slate-700">Tanggal masuk</label>
                                            <input type="date" name="tanggal_masuk" value="{{ $pengungsi->tanggal_masuk?->format('Y-m-d') }}" required
                                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        </div>
                                        <div class="md:col-span-2 xl:col-span-3">
                                            <p class="mb-2 text-xs font-semibold text-slate-700">Kategori Kelompok Rentan</p>
                                            <p class="mb-2 text-xs text-slate-500">Balita dan lansia ditentukan otomatis berdasarkan usia. Kategori berikut dapat dipilih sesuai kondisi pengungsi.</p>
                                            <div class="flex flex-wrap gap-4">
                                                @foreach (['ibu_hamil' => 'Ibu hamil', 'ibu_menyusui' => 'Ibu menyusui', 'disabilitas' => 'Penyandang disabilitas'] as $value => $label)
                                                    <label class="inline-flex items-center gap-2 text-sm">
                                                        <input type="checkbox" name="kondisi[]" value="{{ $value }}"
                                                            @checked($pengungsi->kelompokRentan->contains('kode', $value))>
                                                        {{ $label }}
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                        <div class="md:col-span-2 xl:col-span-3">
                                            <label class="mb-1 block text-xs font-semibold text-slate-700">Kebutuhan khusus</label>
                                            <textarea name="kebutuhan_khusus" rows="2"
                                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $pengungsi->kebutuhan_khusus }}</textarea>
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-xs font-semibold text-slate-700">Status pengungsi</label>
                                            <select name="status_pengungsi" required data-status-select
                                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                                @foreach (['terdaftar' => 'Terdaftar', 'kembali' => 'Kembali', 'selesai' => 'Selesai'] as $value => $label)
                                                    <option value="{{ $value }}" @selected($pengungsi->status_pengungsi === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div data-tanggal-keluar-wrap class="{{ in_array($pengungsi->status_pengungsi, ['kembali', 'selesai'], true) ? '' : 'hidden' }}">
                                            <label class="mb-1 block text-xs font-semibold text-slate-700">Tanggal keluar
                                                <span class="font-normal text-slate-500">(wajib untuk status Kembali/Selesai)</span>
                                            </label>
                                            <input type="date" name="tanggal_keluar" value="{{ $pengungsi->tanggal_keluar?->format('Y-m-d') }}"
                                                min="{{ $pengungsi->tanggal_masuk?->format('Y-m-d') }}" max="{{ now()->toDateString() }}"
                                                data-tanggal-keluar
                                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        </div>
                                        <div class="flex items-end justify-end gap-2 md:col-span-2 xl:col-span-3">
                                            <button type="button" data-toggle-panel="edit-panel-{{ $pengungsi->id }}"
                                                class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                                            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900">Simpan perubahan</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                            @if ($pengungsi->status_pengungsi === 'terdaftar')
                                <tr id="mutasi-panel-{{ $pengungsi->id }}" class="hidden bg-blue-50/50">
                                    <td colspan="6" class="px-4 py-4">
                                        <div class="grid grid-cols-1 gap-4 rounded-xl border border-blue-100 bg-white p-4 lg:grid-cols-2">
                                            <div>
                                                <h3 class="text-sm font-bold text-slate-800">Pemindahan Pengungsi</h3>
                                                <p class="mt-1 text-xs text-slate-500">Pilih Posko tujuan yang sudah disetujui dan sedang aktif. Data pengungsi akan berpindah dari Posko ini ke Posko tujuan.</p>
                                                <form method="POST" action="{{ route('posko.pengungsi.mutasi', $pengungsi) }}" class="mt-4 space-y-3">
                                                    @csrf
                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-700">Posko tujuan *</label>
                                                        <select name="posko_tujuan_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                                            <option value="">— Pilih Posko tujuan —</option>
                                                            @foreach ($poskoTujuan as $tujuan)
                                                                <option value="{{ $tujuan->id }}">{{ $tujuan->nama_posko }} — {{ $tujuan->desa }}, {{ $tujuan->kecamatan }}</option>
                                                            @endforeach
                                                        </select>
                                                        @if ($poskoTujuan->isEmpty())
                                                            <p class="mt-1 text-xs text-amber-700">Belum ada Posko lain yang disetujui dan aktif sebagai tujuan pemindahan.</p>
                                                        @endif
                                                    </div>
                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-700">Tanggal pemindahan *</label>
                                                        <input type="date" name="tanggal_mutasi" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required
                                                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                    </div>
                                                    <div>
                                                        <label class="mb-1 block text-xs font-semibold text-slate-700">Catatan (opsional)</label>
                                                        <textarea name="catatan" rows="2" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Alasan atau keterangan pemindahan"></textarea>
                                                    </div>
                                                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">
                                                        <button type="button" data-toggle-panel="mutasi-panel-{{ $pengungsi->id }}" aria-expanded="true"
                                                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                                                        <button type="submit" @disabled($poskoTujuan->isEmpty())
                                                            onclick="return confirm('Pindahkan {{ addslashes($pengungsi->nama_lengkap) }} ke Posko tujuan yang dipilih?')"
                                                            class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-50">Konfirmasi pemindahan</button>
                                                    </div>
                                                </form>
                                            </div>
                                            <div class="border-t border-slate-100 pt-4 lg:border-l lg:border-t-0 lg:pl-4 lg:pt-0">
                                                <h4 class="text-sm font-bold text-slate-800">Riwayat Pemindahan</h4>
                                                @if ($pengungsi->riwayatMutasi->isNotEmpty())
                                                    <ol class="mt-3 space-y-3">
                                                        @foreach ($pengungsi->riwayatMutasi as $riwayat)
                                                            <li class="border-l-2 border-blue-200 pl-3">
                                                                <p class="text-xs font-semibold text-slate-700">{{ $riwayat->poskoAsal?->nama_posko ?? 'Posko asal' }} → {{ $riwayat->poskoTujuan?->nama_posko ?? 'Posko tujuan' }}</p>
                                                                <p class="mt-1 text-xs text-slate-500">{{ $riwayat->tanggal_mutasi?->format('d-m-Y') }} · Diproses oleh {{ $riwayat->petugas?->nama ?? 'Petugas' }}</p>
                                                                @if ($riwayat->catatan)
                                                                    <p class="mt-1 text-xs text-slate-600">{{ $riwayat->catatan }}</p>
                                                                @endif
                                                            </li>
                                                        @endforeach
                                                    </ol>
                                                @else
                                                    <p class="mt-2 text-xs text-slate-500">Belum ada riwayat pemindahan untuk pengungsi ini.</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada data pengungsi pada Posko ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($daftarPengungsi->hasPages())
                <div class="border-t border-slate-200 p-4">{{ $daftarPengungsi->links() }}</div>
            @endif
        </div>
    </div>

    <script>
        (() => {
            const statusBox = document.getElementById('pengungsi-status');
            const labels = {
                balita: 'Balita',
                lansia: 'Lansia',
                ibu_hamil: 'Ibu hamil',
                ibu_menyusui: 'Ibu menyusui',
                disabilitas: 'Disabilitas'
            };

            document.querySelectorAll('[data-toggle-panel]').forEach((button) => {
                button.addEventListener('click', () => {
                    const panel = document.getElementById(button.dataset.togglePanel);
                    if (!panel) return;
                    const willOpen = panel.classList.contains('hidden');
                    panel.classList.toggle('hidden', !willOpen);
                    document.querySelectorAll('[data-toggle-panel="' + button.dataset.togglePanel + '"]')
                        .forEach((control) => control.setAttribute('aria-expanded', String(willOpen)));
                });
            });

            document.querySelectorAll('[data-status-select]').forEach((select) => {
                const form = select.closest('form');
                const wrapper = form.querySelector('[data-tanggal-keluar-wrap]');
                const dateInput = form.querySelector('[data-tanggal-keluar]');
                const sync = () => {
                    const required = ['kembali', 'selesai'].includes(select.value);
                    wrapper.classList.toggle('hidden', !required);
                    dateInput.required = required;
                    if (!required) dateInput.value = '';
                };
                select.addEventListener('change', sync);
                sync();
            });

            document.querySelectorAll('form[data-async-update]').forEach((form) => {
                form.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const button = form.querySelector('button[type="submit"]');
                    const originalText = button.textContent;
                    button.disabled = true;
                    button.textContent = 'Menyimpan...';
                    try {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            body: new FormData(form),
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin'
                        });
                        const result = await response.json();
                        if (!response.ok) {
                            const messages = result.errors ? Object.values(result.errors).flat().join(' ') : (result.message || 'Perubahan gagal disimpan.');
                            throw new Error(messages);
                        }
                        const data = result.pengungsi;
                        const row = document.getElementById('pengungsi-' + data.id);
                        if (row) {
                            row.querySelector('[data-field="nama_lengkap"]').textContent = data.nama_lengkap;
                            row.querySelector('[data-field="usia"]').textContent = data.usia + ' tahun';
                            row.querySelector('[data-field="kelompok_rentan"]').textContent = data.kelompok_rentan.map((item) => labels[item] || item).join(', ') || 'Tidak ada';
                            row.querySelector('[data-field="status_pengungsi"]').textContent = data.status_pengungsi.replaceAll('_', ' ').replace(/\b\w/g, (char) => char.toUpperCase());
                            row.querySelector('[data-field="tanggal_masuk"]').textContent = data.tanggal_masuk ? new Date(data.tanggal_masuk + 'T00:00:00').toLocaleDateString('id-ID') : '-';
                            row.querySelector('[data-field="tanggal_keluar"]').textContent = data.tanggal_keluar ? new Date(data.tanggal_keluar + 'T00:00:00').toLocaleDateString('id-ID') : 'Belum keluar';
                            form.querySelector('[name="nama_lengkap"]').value = data.nama_lengkap;
                            form.querySelector('[name="usia"]').value = data.usia;
                            form.querySelector('[name="status_pengungsi"]').value = data.status_pengungsi;
                            form.querySelector('[name="tanggal_masuk"]').value = data.tanggal_masuk || '';
                            form.querySelector('[name="tanggal_keluar"]').value = data.tanggal_keluar || '';
                            form.querySelector('[data-tanggal-keluar-wrap]').classList.toggle('hidden', !['kembali', 'selesai'].includes(data.status_pengungsi));
                            form.querySelector('[data-tanggal-keluar]').required = ['kembali', 'selesai'].includes(data.status_pengungsi);
                            form.querySelectorAll('[name="kondisi[]"]').forEach((input) => { input.checked = data.kelompok_rentan.includes(input.value); });
                            form.querySelector('[name="kebutuhan_khusus"]').value = data.kebutuhan_khusus || '';
                        }
                        statusBox.textContent = result.message;
                        statusBox.classList.remove('hidden', 'bg-red-50', 'border-red-200', 'text-red-700');
                        statusBox.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-800');
                    } catch (error) {
                        statusBox.textContent = error.message;
                        statusBox.classList.remove('hidden', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-800');
                        statusBox.classList.add('bg-red-50', 'border-red-200', 'text-red-700');
                    } finally {
                        button.disabled = false;
                        button.textContent = originalText;
                    }
                });
            });
        })();
    </script>

</body>

</html>
