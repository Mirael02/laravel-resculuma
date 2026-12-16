<?php

namespace App\\Http\\Controllers;

use App\\Models\\LogistikTransaction;
use App\\Models\\Posko;
use App\\Models\\PoskoStock;
use App\\Models\\Scopes\\PoskoScope;
use Illuminate\\Http\\Request;
use Illuminate\\View\\View;

class AuditPublikController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'posko' => ['nullable', 'integer', 'exists:posko,id'],
            'jenis' => ['nullable', 'in:masuk,keluar'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = LogistikTransaction::query()
            ->with([
                'posko:id,nama_posko',
                'item:id,nama_barang,kode_barang,satuan',
            ])
            ->where('is_public_audit', true)
            ->whereHas('posko', fn ($posko) => $posko
                ->where('status_verifikasi', 'disetujui'));

        if (! empty($filters['posko'])) {
            $query->where('id_posko', $filters['posko']);
        }

        if (! empty($filters['jenis'])) {
            $query->where('jenis_transaksi', $filters['jenis']);
        }

        if (! empty($filters['tanggal_mulai'])) {
            $query->whereDate('tanggal_transaksi', '>=', $filters['tanggal_mulai']);
        }

        if (! empty($filters['tanggal_akhir'])) {
            $query->whereDate('tanggal_transaksi', '<=', $filters['tanggal_akhir']);
        }

        if (! empty($filters['q'])) {
            $keyword = $filters['q'];
            $query->whereHas('item', fn ($item) => $item
                ->where('nama_barang', 'ilike', "%{$keyword}%")
                ->orWhere('kode_barang', 'ilike', "%{$keyword}%"));
        }

        $ringkasan = [
            'masuk' => (clone $query)->where('jenis_transaksi', 'masuk')->sum('jumlah'),
            'keluar' => (clone $query)->where('jenis_transaksi', 'keluar')->sum('jumlah'),
            'transaksi' => (clone $query)->count(),
        ];

        $transaksi = $query
            ->latest('tanggal_transaksi')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $daftarPosko = Posko::query()
            ->where('status_verifikasi', 'disetujui')
            ->orderBy('nama_posko')
            ->get(['id', 'nama_posko']);

        $stokPublik = PoskoStock::withoutGlobalScope(PoskoScope::class)
            ->with([
                'posko' => fn ($posko) => $posko->withoutGlobalScope(PoskoScope::class),
                'item.kategori',
            ])
            ->whereHas('posko', fn ($posko) => $posko
                ->withoutGlobalScope(PoskoScope::class)
                ->where('status_verifikasi', 'disetujui'))
            ->get()
            ->filter(fn ($stok) => $stok->posko !== null)
            ->groupBy('id_posko');

        $ringkasanStok = [
            'posko' => $stokPublik->count(),
            'jenis_barang' => $stokPublik->flatten(1)->count(),
            'kritis' => $stokPublik->flatten(1)->where('status_stok', 'kritis')->count(),
            'menipis' => $stokPublik->flatten(1)->where('status_stok', 'menipis')->count(),
        ];

        return view('audit-publik.index', compact(
            'transaksi',
            'daftarPosko',
            'filters',
            'ringkasan',
            'stokPublik',
            'ringkasanStok'
        ));
    }
}
