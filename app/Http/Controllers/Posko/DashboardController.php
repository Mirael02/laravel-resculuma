<?php

namespace App\\Http\\Controllers\\Posko;

use App\\Http\\Controllers\\Controller;
use App\\Models\\LogistikRequest;
use App\\Models\\LaporanWarga;
use App\\Models\\Posko;
use App\\Models\\PoskoStock;
use Illuminate\\Database\\Query\\JoinClause;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\View\\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $hasAssignedPosko = $user->id_posko !== null;

        $posko = null;
        $rekapPengungsi = [
            'total' => 0,
            'balita' => 0,
            'lansia' => 0,
            'ibu_hamil' => 0,
        ];
        $rekapStok = [
            'total_item' => 0,
            'total_unit' => 0,
            'aman' => 0,
            'menipis' => 0,
            'kritis' => 0,
        ];
        $rekapPermintaan = [
            'total' => 0,
            'menunggu' => 0,
            'diproses' => 0,
            'dipenuhi' => 0,
            'ditolak' => 0,
        ];
        $stokTerbaru = collect();
        $permintaanTerbaru = collect();
        $jumlahLaporanBaru = 0;
        $laporanTerbaru = collect();
        $dataPetaLaporan = collect();

        if ($hasAssignedPosko) {
            $idPosko = (int) $user->id_posko;
            $posko = Posko::query()->find($idPosko);

            $rekapPengungsi['total'] = DB::table('pengungsi')
                ->where('id_posko', $idPosko)
                ->where('status_pengungsi', 'terdaftar')
                ->count();

            $kelompokRentan = DB::table('pengungsi_kelompok_rentan')
                ->join('pengungsi', 'pengungsi.id', '=', 'pengungsi_kelompok_rentan.pengungsi_id')
                ->where('pengungsi.id_posko', $idPosko)
                ->where('pengungsi.status_pengungsi', 'terdaftar')
                ->whereIn('pengungsi_kelompok_rentan.kategori', ['balita', 'lansia', 'ibu_hamil'])
                ->select('pengungsi_kelompok_rentan.kategori')
                ->selectRaw('COUNT(DISTINCT pengungsi.id) AS total')
                ->groupBy('pengungsi_kelompok_rentan.kategori')
                ->get()
                ->keyBy('kategori');

            $rekapPengungsi['balita'] = (int) ($kelompokRentan->get('balita')->total ?? 0);
            $rekapPengungsi['lansia'] = (int) ($kelompokRentan->get('lansia')->total ?? 0);
            $rekapPengungsi['ibu_hamil'] = (int) ($kelompokRentan->get('ibu_hamil')->total ?? 0);

            $stokTerbaru = PoskoStock::query()
                ->with('item')
                ->where('id_posko', $idPosko)
                ->orderByRaw("CASE status_stok WHEN 'kritis' THEN 1 WHEN 'menipis' THEN 2 ELSE 3 END")
                ->latest('updated_at')
                ->limit(5)
                ->get();

            $rekapStok['total_item'] = PoskoStock::query()
                ->where('id_posko', $idPosko)
                ->count();
            $rekapStok['total_unit'] = (int) PoskoStock::query()
                ->where('id_posko', $idPosko)
                ->sum('jumlah_tersedia');

            $statusStok = PoskoStock::query()
                ->where('id_posko', $idPosko)
                ->select('status_stok')
                ->selectRaw('COUNT(*) AS total')
                ->groupBy('status_stok')
                ->pluck('total', 'status_stok');

            $rekapStok['aman'] = (int) ($statusStok->get('aman') ?? 0);
            $rekapStok['menipis'] = (int) ($statusStok->get('menipis') ?? 0);
            $rekapStok['kritis'] = (int) ($statusStok->get('kritis') ?? 0);

            $permintaanQuery = LogistikRequest::query()
                ->where('id_pemohon_posko', $idPosko);

            $rekapPermintaan['total'] = (clone $permintaanQuery)->count();
            $rekapPermintaan['menunggu'] = (clone $permintaanQuery)
                ->where('status', 'menunggu')
                ->count();
            $rekapPermintaan['diproses'] = (clone $permintaanQuery)
                ->whereIn('status', ['disetujui', 'ditindaklanjuti'])
                ->count();
            $rekapPermintaan['dipenuhi'] = (clone $permintaanQuery)
                ->where('status', 'dipenuhi')
                ->count();
            $rekapPermintaan['ditolak'] = (clone $permintaanQuery)
                ->where('status', 'ditolak')
                ->count();

            $permintaanTerbaru = (clone $permintaanQuery)
                ->with('item')
                ->latest('created_at')
                ->limit(5)
                ->get();

            $laporanQuery = LaporanWarga::query()
                ->where('id_posko', $idPosko);

            $jumlahLaporanBaru = (clone $laporanQuery)
                ->where('status_laporan', 'terkirim')
                ->count();

            $laporanTerbaru = (clone $laporanQuery)
                ->select([
                    'id',
                    'kode_laporan',
                    'kategori_pelapor',
                    'status_laporan',
                    'latitude',
                    'longitude',
                    'created_at',
                ])
                ->latest()
                ->limit(5)
                ->get();

            $dataPetaLaporan = $laporanTerbaru
                ->filter(function ($laporan) {
                    return $laporan->latitude !== null
                        && $laporan->longitude !== null
                        && is_numeric($laporan->latitude)
                        && is_numeric($laporan->longitude)
                        && (float) $laporan->latitude >= -90
                        && (float) $laporan->latitude <= 90
                        && (float) $laporan->longitude >= -180
                        && (float) $laporan->longitude <= 180;
                })
                ->map(function ($laporan) {
                    return [
                        'latitude' => (float) $laporan->latitude,
                        'longitude' => (float) $laporan->longitude,
                        'code' => $laporan->kode_laporan,
                        'status' => str_replace('_', ' ', $laporan->status_laporan),
                    ];
                })
                ->values();
        }

        return view('posko.dashboard', compact(
            'hasAssignedPosko',
            'posko',
            'rekapPengungsi',
            'rekapStok',
            'rekapPermintaan',
            'stokTerbaru',
            'permintaanTerbaru',
            'jumlahLaporanBaru',
            'laporanTerbaru',
            'dataPetaLaporan'
        ));
    }
}
