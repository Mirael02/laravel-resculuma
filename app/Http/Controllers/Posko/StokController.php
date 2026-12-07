<?php

namespace App\Http\Controllers\Posko;

use App\Http\Controllers\Controller;
use App\Models\LogistikItem;
use App\Models\PoskoStock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StokController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', PoskoStock::class);

        // Otomatis tersaring berdasarkan id_posko petugas yang login via PoskoScope
        $daftarStok = PoskoStock::with('itemLogistik')
            ->latest('updated_at')
            ->paginate(15);

        $daftarItem = LogistikItem::orderBy('nama_item')->get();

        return view('posko.stok.index', compact('daftarStok', 'daftarItem'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', PoskoStock::class);

        $validated = $request->validate([
            'id_item_logistik' => ['required', 'exists:logistik_items,id'],
            'jumlah_tersedia' => ['required', 'integer', 'min:0'],
            'ambang_batas_kritis' => ['required', 'integer', 'min:1'],
        ]);

        $statusStok = $this->hitungStatusStok(
            (int) $validated['jumlah_tersedia'],
            (int) $validated['ambang_batas_kritis']
        );

        // Query tetap terisolasi pada posko petugas yang login berkat PoskoScope
        $stok = PoskoStock::where('id_item_logistik', $validated['id_item_logistik'])->first();

        if ($stok) {
            Gate::authorize('update', $stok);

            $stok->update([
                'jumlah_tersedia' => $validated['jumlah_tersedia'],
                'ambang_batas_kritis' => $validated['ambang_batas_kritis'],
                'status_stok' => $statusStok,
                'last_synced_at' => now(),
            ]);
        } else {
            // id_posko otomatis diisi oleh trait BelongsToPosko
            PoskoStock::create([
                ...$validated,
                'status_stok' => $statusStok,
                'last_synced_at' => now(),
            ]);
        }

        return back()->with('status', 'Data stok logistik posko berhasil disimpan.');
    }

    public function update(Request $request, PoskoStock $stok): RedirectResponse
    {
        // Memblokir akses jika mencoba mengubah stok milik posko lain
        Gate::authorize('update', $stok);

        $validated = $request->validate([
            'jumlah_tersedia' => ['required', 'integer', 'min:0'],
            'ambang_batas_kritis' => ['required', 'integer', 'min:1'],
        ]);

        $stok->update([
            ...$validated,
            'status_stok' => $this->hitungStatusStok(
                (int) $validated['jumlah_tersedia'],
                (int) $validated['ambang_batas_kritis']
            ),
            'last_synced_at' => now(),
        ]);

        return back()->with('status', 'Stok logistik berhasil diperbarui.');
    }

    public function destroy(PoskoStock $stok): RedirectResponse
    {
        Gate::authorize('delete', $stok);

        $stok->delete();

        return back()->with('status', 'Item stok dihapus dari daftar posko.');
    }

    private function hitungStatusStok(int $jumlah, int $ambangKritis): string
    {
        if ($jumlah <= $ambangKritis) {
            return 'kritis';
        }

        if ($jumlah <= ($ambangKritis * 2)) {
            return 'menipis';
        }

        return 'aman';
    }
}