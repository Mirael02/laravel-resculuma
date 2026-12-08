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
        <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider bg-blue-100 text-blue-700 px-2.5 py-1 rounded">Admin Posko</span>
                    <a href="{{ route('posko.dashboard') }}" class="text-xs text-slate-500 hover:text-orange-600">&larr; Dashboard Posko</a>
                </div>
                <h1 class="text-xl font-bold mt-2">Manajemen Data Pengungsi</h1>
                <p class="text-sm text-slate-500">{{ auth()->user()->posko?->nama_posko ?? 'Posko Belum Ditugaskan' }} — pencatatan dan pemutakhiran data pengungsi di Posko Anda.</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-sm rounded-lg transition">Logout</button>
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

        <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
            <h2 class="text-base font-bold mb-4">Tambah Data Pengungsi</h2>
            <form method="POST" action="{{ route('posko.pengungsi.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @csrf
                <div>
                    <label for="nik" class="block text-xs font-semibold text-slate-700 mb-1">NIK *</label>
                    <input id="nik" name="nik" value="{{ old('nik') }}" inputmode="numeric" maxlength="16" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="nama_lengkap" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                    <input id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="jenis_kelamin" class="block text-xs font-semibold text-slate-700 mb-1">Jenis Kelamin *</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="">— Pilih —</option>
                        <option value="laki_laki" @selected(old('jenis_kelamin') === 'laki_laki')>Laki-laki</option>
                        <option value="perempuan" @selected(old('jenis_kelamin') === 'perempuan')>Perempuan</option>
                    </select>
                </div>
                <div>
                    <label for="usia" class="block text-xs font-semibold text-slate-700 mb-1">Usia (tahun) *</label>
                    <input id="usia" type="number" name="usia" min="0" max="130" value="{{ old('usia') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="desa_asal" class="block text-xs font-semibold text-slate-700 mb-1">Desa Asal *</label>
                    <input id="desa_asal" name="desa_asal" value="{{ old('desa_asal') }}" maxlength="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="kecamatan_asal" class="block text-xs font-semibold text-slate-700 mb-1">Kecamatan Asal *</label>
                    <input id="kecamatan_asal" name="kecamatan_asal" value="{{ old('kecamatan_asal') }}" maxlength="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="kelompok_rentan" class="block text-xs font-semibold text-slate-700 mb-1">Kategori *</label>
                    <select id="kelompok_rentan" name="kelompok_rentan" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="">— Pilih kategori —</option>
                        <option value="balita" @selected(old('kelompok_rentan') === 'balita')>Balita</option>
                        <option value="ibu_hamil" @selected(old('kelompok_rentan') === 'ibu_hamil')>Ibu Hamil</option>
                        <option value="lansia" @selected(old('kelompok_rentan') === 'lansia')>Lansia</option>
                    </select>
                </div>
                <div>
                    <label for="tanggal_masuk" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Masuk *</label>
                    <input id="tanggal_masuk" type="date" name="tanggal_masuk" value="{{ old('tanggal_masuk', now()->toDateString()) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-3">
                    <label for="kebutuhan_khusus" class="block text-xs font-semibold text-slate-700 mb-1">Kebutuhan Khusus</label>
                    <textarea id="kebutuhan_khusus" name="kebutuhan_khusus" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('kebutuhan_khusus') }}</textarea>
                </div>
                <div class="md:col-span-3 flex justify-end pt-2 border-t border-slate-100">
                    <button type="submit" class="px-5 py-2.5 bg-orange-600 hover:bg-orange-700 text-white font-semibold text-sm rounded-lg transition">Simpan Data Pengungsi</button>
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
                            <th class="py-3 px-4">Kategori</th>
                            <th class="py-3 px-4">Tanggal Masuk</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Perbarui Data</th>
                            <th class="py-3 px-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarPengungsi as $pengungsi)
                            <tr id="pengungsi-{{ $pengungsi->id }}" class="align-top hover:bg-slate-50/70">
                                <td class="py-3.5 px-4 min-w-48">
                                    <p class="font-semibold" data-field="nama_lengkap">{{ $pengungsi->nama_lengkap }}</p>
                                    <p class="text-xs text-slate-500">NIK: {{ $pengungsi->nik }}</p>
                                    <p class="text-xs text-slate-500">{{ ucfirst(str_replace('_', '-', $pengungsi->jenis_kelamin)) }} · {{ $pengungsi->usia }} tahun</p>
                                </td>
                                <td class="py-3.5 px-4">{{ $pengungsi->desa_asal }}, {{ $pengungsi->kecamatan_asal }}</td>
                                <td class="py-3.5 px-4" data-field="kelompok_rentan">{{ match ($pengungsi->kelompok_rentan) { 'balita' => 'Balita', 'ibu_hamil' => 'Ibu Hamil', 'lansia' => 'Lansia', default => $pengungsi->kelompok_rentan } }}</td>
                                <td class="py-3.5 px-4 whitespace-nowrap" data-field="tanggal_masuk">{{ $pengungsi->tanggal_masuk?->format('d-m-Y') }}</td>
                                <td class="py-3.5 px-4" data-field="status_pengungsi">{{ ucfirst(str_replace('_', ' ', $pengungsi->status_pengungsi)) }}</td>
                                <td class="py-3.5 px-4 min-w-72">
                                    <form method="POST" action="{{ route('posko.pengungsi.update', $pengungsi) }}" class="space-y-2" data-async-update>
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="nama_lengkap" value="{{ $pengungsi->nama_lengkap }}" required maxlength="255" aria-label="Nama lengkap" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                        <div class="grid grid-cols-2 gap-2">
                                            <input type="number" name="usia" value="{{ $pengungsi->usia }}" min="0" max="130" required aria-label="Usia" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                            <select name="kelompok_rentan" required aria-label="Kategori" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                <option value="balita" @selected($pengungsi->kelompok_rentan === 'balita')>Balita</option>
                                                <option value="ibu_hamil" @selected($pengungsi->kelompok_rentan === 'ibu_hamil')>Ibu Hamil</option>
                                                <option value="lansia" @selected($pengungsi->kelompok_rentan === 'lansia')>Lansia</option>
                                            </select>
                                        </div>
                                        <textarea name="kebutuhan_khusus" rows="2" aria-label="Kebutuhan khusus" placeholder="Kebutuhan khusus" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">{{ $pengungsi->kebutuhan_khusus }}</textarea>
                                        <label class="block text-xs text-slate-600">Tanggal masuk
                                            <input type="date" name="tanggal_masuk" value="{{ $pengungsi->tanggal_masuk?->format('Y-m-d') }}" required aria-label="Tanggal masuk" class="w-full mt-1 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                        </label>
                                        <select name="status_pengungsi" required aria-label="Status pengungsi" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                            @foreach (['terdaftar' => 'Terdaftar', 'pindah_posko' => 'Pindah Posko', 'kembali' => 'Kembali', 'selesai' => 'Selesai'] as $value => $label)
                                                <option value="{{ $value }}" @selected($pengungsi->status_pengungsi === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <input type="date" name="tanggal_keluar" value="{{ $pengungsi->tanggal_keluar?->format('Y-m-d') }}" aria-label="Tanggal keluar" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                        <button type="submit" class="w-full px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-lg">Simpan Perubahan</button>
                                    </form>
                                </td>
                                <td class="py-3.5 px-4">
                                    <form method="POST" action="{{ route('posko.pengungsi.destroy', $pengungsi) }}" onsubmit="return confirm('Hapus data pengungsi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-semibold rounded-lg">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-8 px-4 text-center text-slate-500">Belum ada data pengungsi pada Posko ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($daftarPengungsi->hasPages())
                <div class="p-4 border-t border-slate-200">{{ $daftarPengungsi->links() }}</div>
            @endif
        </div>
    </div>

    <script>
        (() => {
            const statusBox = document.getElementById('pengungsi-status');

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
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            credentials: 'same-origin'
                        });

                        const result = await response.json();

                        if (!response.ok) {
                            const messages = result.errors
                                ? Object.values(result.errors).flat().join(' ')
                                : (result.message || 'Perubahan gagal disimpan.');
                            throw new Error(messages);
                        }

                        const data = result.pengungsi;
                        const row = document.getElementById('pengungsi-' + data.id);

                        if (row) {
                            row.querySelector('[data-field="nama_lengkap"]').textContent = data.nama_lengkap;
                            row.querySelector('[data-field="kelompok_rentan"]').textContent = ({
                                balita: 'Balita',
                                ibu_hamil: 'Ibu Hamil',
                                lansia: 'Lansia'
                            })[data.kelompok_rentan] || data.kelompok_rentan;
                            row.querySelector('[data-field="status_pengungsi"]').textContent =
                                data.status_pengungsi.replaceAll('_', ' ').replace(/\\b\\w/g, (char) => char.toUpperCase());
                            row.querySelector('[data-field="tanggal_masuk"]').textContent =
                                data.tanggal_masuk
                                    ? new Date(data.tanggal_masuk + 'T00:00:00').toLocaleDateString('id-ID')
                                    : '-';

                            form.querySelector('[name="nama_lengkap"]').value = data.nama_lengkap;
                            form.querySelector('[name="usia"]').value = data.usia;
                            form.querySelector('[name="kelompok_rentan"]').value = data.kelompok_rentan;
                            form.querySelector('[name="kebutuhan_khusus"]').value = data.kebutuhan_khusus || '';
                            form.querySelector('[name="status_pengungsi"]').value = data.status_pengungsi;
                            form.querySelector('[name="tanggal_masuk"]').value = data.tanggal_masuk || '';
                            const tanggalKeluarInput = form.querySelector('[name="tanggal_keluar"]');
                            if (tanggalKeluarInput) {
                                tanggalKeluarInput.value = data.tanggal_keluar || '';
                            }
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
