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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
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

        $kelompokRentan = DB::table('pengungsi_kelompok_rentan')
            ->join('pengungsi', 'pengungsi.id', '=', 'pengungsi_kelompok_rentan.pengungsi_id')
            ->where('pengungsi.id_posko', $idPosko)
            ->where('pengungsi.status_pengungsi', 'terdaftar')
            ->whereIn('pengungsi_kelompok_rentan.kategori', ['balita', 'ibu_hamil', 'lansia'])
            ->select('pengungsi_kelompok_rentan.kategori')
            ->selectRaw('COUNT(DISTINCT pengungsi.id) AS total')
            ->groupBy('pengungsi_kelompok_rentan.kategori')
            ->get()
            ->keyBy('kategori');

        $rekapPengungsi = [
            'total' => Pengungsi::where('id_posko', $idPosko)
                ->where('status_pengungsi', 'terdaftar')
                ->count(),
            'balita' => (int) ($kelompokRentan->get('balita')->total ?? 0),
            'ibu_hamil' => (int) ($kelompokRentan->get('ibu_hamil')->total ?? 0),
            'lansia' => (int) ($kelompokRentan->get('lansia')->total ?? 0),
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

    /**
     * Pencatatan stok awal tetap dibuat sebagai transaksi barang masuk agar
     * jumlah stok tidak pernah berubah tanpa jejak audit.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', PoskoStock::class);

        $validated = $request->validate([
            'id_item_logistik' => ['required', 'exists:logistik_items,id'],
            'jumlah_tersedia' => ['required', 'integer', 'min:1'],
            'ambang_batas_kritis' => ['nullable', 'integer', 'min:1'],
            'sumber_atau_tujuan' => ['required', 'string', 'max:255'],
            'tanggal_transaksi' => ['nullable', 'date'],
        ]);

        $item = LogistikItem::findOrFail($validated['id_item_logistik']);

        $trx = $this->stockService->catatTransaksiMasuk(
            (int) $request->user()->id_posko,
            (int) $request->user()->id,
            [
                'id_item_logistik' => $item->id,
                'jumlah' => (int) $validated['jumlah_tersedia'],
                'ambang_batas_kritis' => $validated['ambang_batas_kritis'] ?? null,
                'sumber_atau_tujuan' => $validated['sumber_atau_tujuan'],
                'tanggal_transaksi' => $validated['tanggal_transaksi'] ?? now(),
                'keterangan' => 'Pencatatan stok awal melalui formulir inventaris.',
                'is_public_audit' => false,
            ]
        );

        return back()->with('status', "Stok awal berhasil dicatat sebagai transaksi masuk ({$trx->kode_transaksi}).");
    }

    /**
     * Endpoint ini hanya mengubah ambang batas. Jumlah stok harus diubah
     * melalui transaksi masuk atau keluar.
     */
    public function update(Request $request, PoskoStock $stok): RedirectResponse
    {
        Gate::authorize('update', $stok);

        $validated = $request->validate([
            'ambang_batas_kritis' => ['required', 'integer', 'min:1'],
        ]);

        $kalkulasi = $this->stockService->hitungStatusStok(
            (int) $stok->id_posko,
            $stok->item,
            (int) $stok->jumlah_tersedia,
            (int) $validated['ambang_batas_kritis']
        );

        $stok->update([
            'ambang_batas_kritis' => $validated['ambang_batas_kritis'],
            'status_stok' => $kalkulasi['status_stok'],
            'last_synced_at' => now(),
        ]);

        return back()->with('status', 'Ambang batas dan status stok berhasil diperbarui. Jumlah stok hanya dapat diubah melalui transaksi masuk atau keluar.');
    }

    public function destroy(PoskoStock $stok): RedirectResponse
    {
        Gate::authorize('delete', $stok);

        if ($stok->jumlah_tersedia > 0) {
            throw ValidationException::withMessages([
                'stok' => 'Data stok tidak dapat dihapus selama jumlah barang masih tersedia. Catat transaksi keluar terlebih dahulu.',
            ]);
        }

        $stok->delete();

        return back()->with('status', 'Item stok dengan jumlah nol berhasil dihapus dari daftar posko.');
    }
}
