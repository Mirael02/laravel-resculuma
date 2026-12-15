<?php

namespace App\\Http\\Controllers\\Posko;

use App\\Exports\\RekapitulasiPoskoExport;
use App\\Http\\Controllers\\Controller;
use App\\Models\\LogistikTransaction;
use App\\Models\\Pengungsi;
use App\\Models\\PoskoStock;
use Barryvdh\\DomPDF\\Facade\\Pdf;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\DB;
use Maatwebsite\\Excel\\Facades\\Excel;
use Symfony\\Component\\HttpFoundation\\BinaryFileResponse;

class RekapitulasiExportController extends Controller
{
    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ]);
    }

    public function excel(Request $request): BinaryFileResponse
    {
        $filters = $this->validatedFilters($request);
        $idPosko = (int) $request->user()->id_posko;

        return Excel::download(
            new RekapitulasiPoskoExport(
                $idPosko,
                $filters['tanggal_mulai'] ?? null,
                $filters['tanggal_akhir'] ?? null
            ),
            'rekapitulasi-resculuma-'.$idPosko.'-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function pdf(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $idPosko = (int) $request->user()->id_posko;

        $stok = PoskoStock::query()
            ->with('item.kategori')
            ->where('id_posko', $idPosko)
            ->orderBy('id_item_logistik')
            ->get();

        $transaksi = LogistikTransaction::query()
            ->with('item')
            ->where('id_posko', $idPosko)
            ->when($filters['tanggal_mulai'] ?? null, fn ($query, $date) => $query->whereDate('tanggal_transaksi', '>=', $date))
            ->when($filters['tanggal_akhir'] ?? null, fn ($query, $date) => $query->whereDate('tanggal_transaksi', '<=', $date))
            ->orderBy('tanggal_transaksi')
            ->get();

        $pengungsi = Pengungsi::query()
            ->where('id_posko', $idPosko)
            ->when($filters['tanggal_mulai'] ?? null, fn ($query, $date) => $query->whereDate('tanggal_masuk', '>=', $date))
            ->when($filters['tanggal_akhir'] ?? null, fn ($query, $date) => $query->whereDate('tanggal_masuk', '<=', $date))
            ->get(['jenis_kelamin', 'usia', 'status_pengungsi']);

        $ringkasanPengungsi = collect(['terdaftar', 'pindah_posko', 'kembali', 'selesai'])
            ->map(fn ($status) => [
                'status' => $status,
                'laki_laki' => $pengungsi->where('status_pengungsi', $status)->where('jenis_kelamin', 'laki_laki')->count(),
                'perempuan' => $pengungsi->where('status_pengungsi', $status)->where('jenis_kelamin', 'perempuan')->count(),
                'total' => $pengungsi->where('status_pengungsi', $status)->count(),
            ]);

        $kelompokRentan = DB::table('pengungsi_kelompok_rentan')
            ->join('pengungsi', 'pengungsi.id', '=', 'pengungsi_kelompok_rentan.pengungsi_id')
            ->where('pengungsi.id_posko', $idPosko)
            ->when($filters['tanggal_mulai'] ?? null, fn ($query, $date) => $query->whereDate('pengungsi.tanggal_masuk', '>=', $date))
            ->when($filters['tanggal_akhir'] ?? null, fn ($query, $date) => $query->whereDate('pengungsi.tanggal_masuk', '<=', $date))
            ->select('pengungsi_kelompok_rentan.kategori', DB::raw('COUNT(*) as total'))
            ->groupBy('pengungsi_kelompok_rentan.kategori')
            ->orderBy('pengungsi_kelompok_rentan.kategori')
            ->get();

        return Pdf::loadView('posko.exports.rekapitulasi-pdf', [
            'posko' => $request->user()->posko,
            'filters' => $filters,
            'stok' => $stok,
            'transaksi' => $transaksi,
            'ringkasanPengungsi' => $ringkasanPengungsi,
            'kelompokRentan' => $kelompokRentan,
            'totalPengungsi' => $pengungsi->count(),
        ])->setPaper('a4', 'landscape')
            ->download('rekapitulasi-resculuma-'.$idPosko.'-'.now()->format('Ymd-His').'.pdf');
    }
}
