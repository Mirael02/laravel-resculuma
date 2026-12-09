<?php

namespace App\Http\Controllers\Posko;

use App\Http\Controllers\Controller;
use App\Models\LaporanWarga;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->id_posko === null) {
            $jumlahLaporanBaru = 0;
            $laporanTerbaru = collect();
        } else {
            $laporanQuery = LaporanWarga::query()
                ->where('id_posko', $user->id_posko);

            $jumlahLaporanBaru = (clone $laporanQuery)
                ->where('status_laporan', 'terkirim')
                ->count();

            $laporanTerbaru = (clone $laporanQuery)
                ->select([
                    'id',
                    'kode_laporan',
                    'kategori_pelapor',
                    'status_laporan',
                    'created_at',
                ])
                ->latest()
                ->limit(5)
                ->get();
        }

        return view('posko.dashboard', compact('jumlahLaporanBaru', 'laporanTerbaru'));
    }
}
