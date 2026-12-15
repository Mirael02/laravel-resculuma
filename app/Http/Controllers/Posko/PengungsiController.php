<?php

namespace App\Http\Controllers\Posko;

use App\Http\Controllers\Controller;
use App\Models\Pengungsi;
use App\Models\Posko;
use App\Services\LogistikStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PengungsiController extends Controller
{
    private const KATEGORI_MANUAL = ['ibu_hamil', 'ibu_menyusui', 'disabilitas'];

    public function index(request $request): View
    {
        Gate::authorize('viewAny', Pengungsi::class);

        $daftarPengungsi = Pengungsi::with(['kelompokRentan', 'riwayatMutasi.poskoAsal', 'riwayatMutasi.poskoTujuan', 'riwayatMutasi.petugas'])->latest('tanggal_masuk')->paginate(15);
        $poskoTujuan = Posko::query()
            ->where('status_verifikasi', 'disetujui')
            ->where('status_operasional', 'aktif')
            ->where('id', '!=', $request->user()->id_posko)
            ->orderBy('nama_posko')
            ->get(['id', 'nama_posko', 'desa', 'kecamatan']);
        $statistik = [
            'total' => Pengungsi::where('status_pengungsi', 'terdaftar')->count(),
            'balita' => DB::table('pengungsi_kelompok_rentan')->join('pengungsi', 'pengungsi.id', '=', 'pengungsi_kelompok_rentan.pengungsi_id')->where('pengungsi.id_posko', $request->user()->id_posko)->where('pengungsi.status_pengungsi', 'terdaftar')->where('kategori', 'balita')->count(),
            'lansia' => DB::table('pengungsi_kelompok_rentan')->join('pengungsi', 'pengungsi.id', '=', 'pengungsi_kelompok_rentan.pengungsi_id')->where('pengungsi.id_posko', $request->user()->id_posko)->where('pengungsi.status_pengungsi', 'terdaftar')->where('kategori', 'lansia')->count(),
            'kondisi_lain' => DB::table('pengungsi_kelompok_rentan')->join('pengungsi', 'pengungsi.id', '=', 'pengungsi_kelompok_rentan.pengungsi_id')->where('pengungsi.id_posko', $request->user()->id_posko)->where('pengungsi.status_pengungsi', 'terdaftar')->whereIn('kategori', self::KATEGORI_MANUAL)->count(),
        ];

        return view('posko.pengungsi.index', compact('daftarPengungsi', 'statistik', 'poskoTujuan'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Pengungsi::class);
        $validated = $request->validate([
            'nik' => ['required', 'digits:16', Rule::unique('pengungsi', 'nik')],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['required', Rule::in(['laki_laki', 'perempuan'])],
            'usia' => ['required', 'integer', 'min:0', 'max:130'],
            'desa_asal' => ['required', 'string', 'max:100'],
            'kecamatan_asal' => ['required', 'string', 'max:100'],
            'kondisi' => ['nullable', 'array'],
            'kondisi.*' => ['string', Rule::in(self::KATEGORI_MANUAL)],
            'kebutuhan_khusus' => ['nullable', 'string', 'max:2000'],
            'tanggal_masuk' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $kategori = $this->kategoriBerdasarkanUsia((int) $validated['usia']);
        $kategori = array_merge($kategori, $validated['kondisi'] ?? []);

        $pengungsi = Pengungsi::create([
            ...collect($validated)->except('kondisi')->all(),
            'kelompok_rentan' => $kategori[0] ?? null,
            'recorded_by' => $request->user()->id,
            'status_pengungsi' => 'terdaftar',
        ]);
        $pengungsi->sinkronkanKategoriRentan($kategori, $request->user()->id);

        app(LogistikStockService::class)->sinkronkanSemuaStokPosko((int) $request->user()->id_posko);
        return back()->with('status', 'Data pengungsi berhasil ditambahkan.');
    }

    public function update(Request $request, Pengungsi $pengungsi): Response
    {
        Gate::authorize('update', $pengungsi);
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'usia' => ['required', 'integer', 'min:0', 'max:130'],
            'kondisi' => ['nullable', 'array'],
            'kondisi.*' => ['string', Rule::in(self::KATEGORI_MANUAL)],
            'kebutuhan_khusus' => ['nullable', 'string', 'max:2000'],
            'status_pengungsi' => ['required', Rule::in(['terdaftar', 'kembali', 'selesai'])],
            'tanggal_masuk' => ['required', 'date', 'before_or_equal:today'],
            'tanggal_keluar' => ['nullable', 'date', 'after_or_equal:tanggal_masuk', 'before_or_equal:today'],
        ]);

        if (in_array($validated['status_pengungsi'], ['kembali', 'selesai'], true) && empty($validated['tanggal_keluar'])) {
            throw ValidationException::withMessages(['tanggal_keluar' => 'Tanggal keluar wajib diisi untuk status kembali atau selesai.']);
        }
        if ($validated['status_pengungsi'] === 'terdaftar') {
            $validated['tanggal_keluar'] = null;
        }

        $kategori = array_merge(
            $this->kategoriBerdasarkanUsia((int) $validated['usia']),
            $validated['kondisi'] ?? []
        );
        $pengungsi->update(collect($validated)->except('kondisi')->all() + ['kelompok_rentan' => $kategori[0] ?? null]);
        $pengungsi->sinkronkanKategoriRentan($kategori, $request->user()->id);

        app(LogistikStockService::class)->sinkronkanSemuaStokPosko((int) $pengungsi->id_posko);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data pengungsi berhasil diperbarui.',
                'pengungsi' => [
                    'id' => $pengungsi->id,
                    'nama_lengkap' => $pengungsi->nama_lengkap,
                    'usia' => $pengungsi->usia,
                    'kelompok_rentan' => $pengungsi->kelompokRentan()->pluck('kelompok_rentan_pengungsi.kode')->all(),
                    'kebutuhan_khusus' => $pengungsi->kebutuhan_khusus,
                    'status_pengungsi' => $pengungsi->status_pengungsi,
                    'tanggal_masuk' => $pengungsi->tanggal_masuk?->format('Y-m-d'),
                    'tanggal_keluar' => $pengungsi->tanggal_keluar?->format('Y-m-d'),
                ],
            ]);
        }
        return back()->with('status', 'Data pengungsi berhasil diperbarui.');
    }

    public function mutasi(Request $request, Pengungsi $pengungsi): RedirectResponse
    {
        Gate::authorize('update', $pengungsi);
        $validated = $request->validate([
            'posko_tujuan_id' => ['required', 'integer', Rule::notIn([(int) $pengungsi->id_posko]), Rule::exists('posko', 'id')->where('status_verifikasi', 'disetujui')->where('status_operasional', 'aktif')],
            'tanggal_mutasi' => ['required', 'date', 'before_or_equal:today'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);
        if ($pengungsi->status_pengungsi !== 'terdaftar') {
            throw ValidationException::withMessages(['status_pengungsi' => 'Hanya pengungsi aktif yang dapat dimutasi.']);
        }

        $asal = (int) $pengungsi->id_posko;
        DB::transaction(function () use ($pengungsi, $validated, $asal, $request) {
            $tujuan = Posko::findOrFail($validated['posko_tujuan_id']);
            DB::table('riwayat_mutasi_pengungsi')->insert([
                'pengungsi_id' => $pengungsi->id,
                'posko_asal_id' => $asal,
                'posko_tujuan_id' => $tujuan->id,
                'diproses_oleh' => $request->user()->id,
                'tanggal_mutasi' => $validated['tanggal_mutasi'],
                'catatan' => $validated['catatan'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $pengungsi->forceFill(['id_posko' => $tujuan->id])->save();
        });

        $service = app(LogistikStockService::class);
        $service->sinkronkanSemuaStokPosko($asal);
        $service->sinkronkanSemuaStokPosko((int) $pengungsi->id_posko);
        return back()->with('status', 'Pengungsi berhasil dipindahkan dan riwayat mutasi tersimpan.');
    }

    public function destroy(Pengungsi $pengungsi): RedirectResponse
    {
        Gate::authorize('delete', $pengungsi);
        $idPosko = (int) $pengungsi->id_posko;
        $pengungsi->delete();
        app(LogistikStockService::class)->sinkronkanSemuaStokPosko($idPosko);
        return back()->with('status', 'Data pengungsi dihapus.');
    }

    private function kategoriBerdasarkanUsia(int $usia): array
    {
        if ($usia < 5) return ['balita'];
        if ($usia >= 60) return ['lansia'];
        return [];
    }
}
