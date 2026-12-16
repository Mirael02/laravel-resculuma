<?php

namespace App\\Http\\Controllers\\Admin;

use App\\Http\\Controllers\\Controller;
use App\\Models\\LaporanWarga;
use App\\Models\\Posko;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\View\\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $statistikPengungsiPerPosko = DB::table('pengungsi')
            ->select('id_posko')
            ->selectRaw('COUNT(*) AS total_pengungsi')
            ->where('status_pengungsi', 'terdaftar')
            ->groupBy('id_posko')
            ->get()
            ->keyBy('id_posko');

        $statistikKelompokPerPosko = DB::table('pengungsi_kelompok_rentan')
            ->join('pengungsi', 'pengungsi.id', '=', 'pengungsi_kelompok_rentan.pengungsi_id')
            ->select('pengungsi.id_posko', 'pengungsi_kelompok_rentan.kategori')
            ->selectRaw('COUNT(DISTINCT pengungsi.id) AS total')
            ->where('pengungsi.status_pengungsi', 'terdaftar')
            ->whereIn('pengungsi_kelompok_rentan.kategori', ['balita', 'lansia', 'ibu_hamil'])
            ->groupBy('pengungsi.id_posko', 'pengungsi_kelompok_rentan.kategori')
            ->get()
            ->groupBy('id_posko');

        $daftarPosko = Posko::query()
            ->select(['id', 'kode_posko', 'nama_posko', 'kecamatan', 'status_operasional'])
            ->withCount([
                'pengungsis as total_pengungsi' => fn ($query) => $query
                    ->where('status_pengungsi', 'terdaftar'),
            ])
            ->orderBy('nama_posko')
            ->get()
            ->map(function (Posko $posko) use ($statistikKelompokPerPosko) {
                $kelompok = $statistikKelompokPerPosko->get($posko->id, collect())->keyBy('kategori');
                $posko->total_balita = (int) ($kelompok->get('balita')->total ?? 0);
                $posko->total_lansia = (int) ($kelompok->get('lansia')->total ?? 0);
                $posko->total_ibu_hamil = (int) ($kelompok->get('ibu_hamil')->total ?? 0);
                return $posko;
            });

        $statistikStok = DB::table('posko_stocks')
            ->selectRaw('COALESCE(SUM(jumlah_tersedia), 0) AS total_unit_stok')
            ->selectRaw("SUM(CASE WHEN status_stok = 'aman' THEN 1 ELSE 0 END) AS jumlah_stok_aman")
            ->selectRaw("SUM(CASE WHEN status_stok = 'menipis' THEN 1 ELSE 0 END) AS jumlah_stok_menipis")
            ->selectRaw("SUM(CASE WHEN status_stok = 'kritis' THEN 1 ELSE 0 END) AS jumlah_stok_kritis")
            ->first();

        $statistik = [
            'total_posko' => Posko::count(),
            'posko_aktif' => Posko::where('status_operasional', 'aktif')->count(),
            'total_pengungsi' => (int) $statistikPengungsiPerPosko->sum('total_pengungsi'),
            'total_balita' => (int) $statistikKelompokPerPosko->flatten(1)->where('kategori', 'balita')->sum('total'),
            'total_lansia' => (int) $statistikKelompokPerPosko->flatten(1)->where('kategori', 'lansia')->sum('total'),
            'total_ibu_hamil' => (int) $statistikKelompokPerPosko->flatten(1)->where('kategori', 'ibu_hamil')->sum('total'),
            'total_unit_stok' => (int) ($statistikStok->total_unit_stok ?? 0),
            'jumlah_stok_aman' => (int) ($statistikStok->jumlah_stok_aman ?? 0),
            'jumlah_stok_menipis' => (int) ($statistikStok->jumlah_stok_menipis ?? 0),
            'jumlah_stok_kritis' => (int) ($statistikStok->jumlah_stok_kritis ?? 0),
        ];

        $laporanPeta = LaporanWarga::query()
            ->with('bencana:id,nama_bencana')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereBetween('latitude', [-90, 90])
            ->whereBetween('longitude', [-180, 180])
            ->latest()
            ->get(['id', 'kode_laporan', 'id_bencana', 'latitude', 'longitude', 'status_laporan', 'created_at']);

        $totalLaporanWarga = LaporanWarga::count();

        return view('admin.dashboard', compact(
            'statistik',
            'daftarPosko',
            'laporanPeta',
            'totalLaporanWarga'
        ));
    }
}
