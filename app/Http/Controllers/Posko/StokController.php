<?php

namespace App\Http\Controllers\Posko;

use App\Http\Controllers\Controller;
use App\Models\LogistikItem;
use App\Models\LogistikTransaction;
use App\Models\Pengungsi;
use App\Models\PoskoStock;
use App\Services\LogistikStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StokController extends Controller
{
    public function __construct(
        private readonly LogistikStockService $stockService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', PoskoStock::class);

        $idPosko = (int) $request->user()->id_posko;

        $rekapPengungsi = [
            'total' => Pengungsi::where('status_pengungsi', 'terdaftar')->count(),
            'balita' => Pengungsi::where('status_pengungsi', 'terdaftar')->where('kelompok_rentan', 'balita')->count(),
            'ibu_hamil' => Pengungsi::where('status_pengungsi', 'terdaftar')->where('kelompok_rentan', 'ibu_hamil')->count(),
            'lansia' => Pengungsi::where('status_pengungsi', 'terdaftar')->where('kelompok_rentan', 'lansia')->count(),
        ];

        $daftarStok = PoskoStock::with('item.kategori')
            ->orderByRaw("CASE status_stok WHEN 'kritis' THEN 1 WHEN 'menipis' THEN 2 ELSE 3 END")
            ->latest('updated_at')
            ->get()
            ->map(function (PoskoStock $stok) use ($idPosko) {
                $stok->kalkulasi = $stok->item
                    ? $this->stockService->hitungStatusStok(
                        $idPosko,
                        $stok->item,
                        $stok->jumlah_tersedia,
                        $stok->ambang_batas_kritis
                    )
                    : null;

                return $stok;
            });

        $daftarItem = LogistikItem::with('kategori')
            ->orderBy('nama_barang')
            ->get();

        $riwayatTransaksi = LogistikTransaction::with(['item', 'pencatat'])
            ->where('id_posko', $idPosko)
            ->latest('tanggal_transaksi')
            ->latest('id')
            ->paginate(10);

        return view('posko.stok.index', compact(
            'daftarStok',
            'daftarItem',
            'rekapPengungsi',
            'riwayatTransaksi'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', PoskoStock::class);

        $validated = $request->validate([
            'id_item_logistik' => ['required', 'exists:logistik_items,id'],
            'jumlah_tersedia' => ['required', 'integer', 'min:0'],
            'ambang_batas_kritis' => ['required', 'integer', 'min:1'],
        ]);

        $idPosko = (int) $request->user()->id_posko;
        $item = LogistikItem::findOrFail($validated['id_item_logistik']);

        $kalkulasi = $this->stockService->hitungStatusStok(
            $idPosko,
            $item,
            (int) $validated['jumlah_tersedia'],
            (int) $validated['ambang_batas_kritis']
        );

        $stok = PoskoStock::where('id_item_logistik', $validated['id_item_logistik'])->first();

        if ($stok) {
            Gate::authorize('update', $stok);

            $stok->update([
                'jumlah_tersedia' => $validated['jumlah_tersedia'],
                'ambang_batas_kritis' => $validated['ambang_batas_kritis'],
                'status_stok' => $kalkulasi['status_stok'],
                'last_synced_at' => now(),
            ]);
        } else {
            PoskoStock::create([
                ...$validated,
                'status_stok' => $kalkulasi['status_stok'],
                'last_synced_at' => now(),
            ]);
        }

        return back()->with('status', 'Data stok awal / ambang batas posko berhasil disimpan.');
    }

    public function update(Request $request, PoskoStock $stok): RedirectResponse
    {
        Gate::authorize('update', $stok);

        $validated = $request->validate([
            'jumlah_tersedia' => ['required', 'integer', 'min:0'],
            'ambang_batas_kritis' => ['required', 'integer', 'min:1'],
        ]);

        $kalkulasi = $this->stockService->hitungStatusStok(
            (int) $stok->id_posko,
            $stok->item,
            (int) $validated['jumlah_tersedia'],
            (int) $validated['ambang_batas_kritis']
        );

        $stok->update([
            ...$validated,
            'status_stok' => $kalkulasi['status_stok'],
            'last_synced_at' => now(),
        ]);

        return back()->with('status', 'Ambang batas dan status stok berhasil diperbarui.');
    }

    public function destroy(PoskoStock $stok): RedirectResponse
    {
        Gate::authorize('delete', $stok);

        $stok->delete();

        return back()->with('status', 'Item stok dihapus dari daftar posko.');
    }
}
