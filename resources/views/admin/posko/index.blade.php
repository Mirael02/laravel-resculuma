<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Posko — RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 p-6 text-slate-800">
    <main class="mx-auto max-w-7xl space-y-6">
        <header class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <a href="{{ route('admin.dashboard') }}" class="text-sm text-slate-500 hover:text-orange-600">&larr; Kembali ke Dashboard</a>
            <h1 class="mt-3 text-xl font-bold">Manajemen dan Verifikasi Posko</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola Posko resmi dan periksa pengajuan Posko Swadaya pada halaman yang sama.</p>
            <a href="{{ route('admin.posko.create') }}" class="mt-4 inline-flex rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">Tambah Posko Resmi</a>
        </header>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <ul class="list-inside list-disc space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead class="bg-slate-100 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Informasi Posko</th>
                            <th class="px-4 py-3">Pengusul</th>
                            <th class="px-4 py-3">Bencana</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarPosko as $posko)
                            <tr class="align-top">
                                <td class="px-4 py-4">
                                    <p class="font-semibold">{{ $posko->nama_posko }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $posko->kode_posko }} · {{ ucfirst($posko->jenis_posko) }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $posko->alamat_lengkap }}</p>
                                    <p class="mt-1 text-xs text-slate-500">Koordinator: {{ $posko->nama_koordinator }} · {{ $posko->no_hp_koordinator }}</p>
                                </td>
                                <td class="px-4 py-4">
                                    <p class="font-medium">{{ $posko->pemohon?->nama ?? 'Akun pengusul tidak tersedia' }}</p>
                                    <p class="text-xs text-slate-500">{{ $posko->pemohon?->email ?? '—' }}</p>
                                </td>
                                <td class="px-4 py-4">{{ $posko->bencana?->nama_bencana ?? '—' }}</td>
                                <td class="px-4 py-4">
                                    @php($statusClass = ['menunggu' => 'bg-amber-100 text-amber-800', 'disetujui' => 'bg-emerald-100 text-emerald-800', 'ditolak' => 'bg-red-100 text-red-800'][$posko->status_verifikasi] ?? 'bg-slate-100 text-slate-700')
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClass }}">{{ ucfirst($posko->status_verifikasi) }}</span>
                                    @if ($posko->catatan_verifikasi)
                                        <p class="mt-2 max-w-xs text-xs text-slate-500">Catatan: {{ $posko->catatan_verifikasi }}</p>
                                    @endif
                                </td>
                                <td class="min-w-64 px-4 py-4">
                                    @if ($posko->status_verifikasi === 'menunggu')
                                        <form method="POST" action="{{ route('admin.posko.setujui', $posko) }}" class="mb-3 space-y-2">
                                            @csrf
                                            @method('PATCH')
                                            <textarea name="catatan_verifikasi" rows="2" maxlength="2000" placeholder="Catatan persetujuan (opsional)" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs"></textarea>
                                            <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Setujui & Hubungkan Akun</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.posko.tolak', $posko) }}" class="space-y-2">
                                            @csrf
                                            @method('PATCH')
                                            <textarea name="catatan_verifikasi" rows="2" required maxlength="2000" placeholder="Alasan penolakan wajib diisi" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs"></textarea>
                                            <button type="submit" class="rounded-lg bg-red-600 px-3 py-2 text-xs font-semibold text-white hover:bg-red-700">Tolak Pengajuan</button>
                                        </form>
                                    @else
                                        <p class="text-xs text-slate-500">Diperiksa {{ $posko->verified_at?->format('d/m/Y H:i') ?? '—' }}</p>
                                        @if ($posko->status_verifikasi === 'disetujui')
                                            <p class="mt-2 text-xs text-slate-600">Operasional: <strong>{{ ['aktif' => 'Aktif', 'butuh_bantuan' => 'Butuh Bantuan', 'tidak_aktif' => 'Tidak Aktif', 'penuh' => 'Penuh'][$posko->status_operasional] ?? ucfirst($posko->status_operasional) }}</strong></p>
                                            <form method="POST" action="{{ route('admin.posko.status', $posko) }}" class="mt-3 space-y-2">
                                                @csrf
                                                @method('PATCH')
                                                <label class="block text-xs font-medium text-slate-600">Status Operasional</label>
                                                <select name="status_operasional" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs">
                                                    @foreach (['aktif' => 'Aktif', 'butuh_bantuan' => 'Butuh Bantuan', 'tidak_aktif' => 'Tidak Aktif'] as $value => $label)
                                                        <option value="{{ $value }}" @selected($posko->status_operasional === $value)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="rounded-lg bg-slate-800 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-900">Perbarui Status</button>
                                            </form>
                                            <div class="mt-3 flex flex-wrap gap-2">
                                                <a href="{{ route('admin.posko.edit', $posko) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Ubah Data</a>
                                                <form method="POST" action="{{ route('admin.posko.destroy', $posko) }}" onsubmit="return confirm(&quot;Hapus Posko ini? Penghapusan hanya dapat dilakukan jika belum ada data operasional atau akun petugas terkait.&quot;)">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                                                </form>
                                            </div>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">Belum ada pengajuan Posko.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($daftarPosko->hasPages())
                <div class="border-t border-slate-200 p-4">{{ $daftarPosko->links() }}</div>
            @endif
        </section>
    </main>
</body>
</html>
