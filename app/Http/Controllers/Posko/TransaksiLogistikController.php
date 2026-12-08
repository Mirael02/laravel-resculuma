<?php

namespace App\Http\Controllers\Posko;

use App\Http\Controllers\Controller;
use App\Models\LogistikTransaction;
use App\Services\LogistikStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TransaksiLogistikController extends Controller
{
    public function __construct(
        private readonly LogistikStockService $stockService
    ) {}

    public function storeInbound(Request $request): RedirectResponse
    {
        Gate::authorize('create', LogistikTransaction::class);

        $validated = $request->validate([
            'id_item_logistik' => ['required', 'exists:logistik_items,id'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'sumber_atau_tujuan' => ['required', 'string', 'max:255'],
            'ambang_batas_kritis' => ['nullable', 'integer', 'min:1'],
            'tanggal_transaksi' => ['required', 'date'],
            'keterangan' => ['nullable', 'string'],
            'bukti_foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_public_audit' => ['nullable', 'boolean'],
        ], [
            'id_item_logistik.required' => 'Jenis barang logistik wajib dipilih.',
            'jumlah.min' => 'Jumlah barang masuk minimal 1 unit.',
            'sumber_atau_tujuan.required' => 'Sumber bantuan (nama donatur / drop BPBD) wajib diisi.',
            'tanggal_transaksi.required' => 'Tanggal transaksi wajib diisi.',
            'bukti_foto.image' => 'Bukti foto harus berupa file gambar (JPG, PNG, WEBP).',
            'bukti_foto.max' => 'Ukuran bukti foto maksimal 2 MB.',
        ]);

        if ($request->hasFile('bukti_foto')) {
            $validated['bukti_foto'] = $request->file('bukti_foto')->store('bukti-transaksi', 'public');
        }

        $validated['is_public_audit'] = $request->boolean('is_public_audit');

        $trx = $this->stockService->catatTransaksiMasuk(
            (int) $request->user()->id_posko,
            (int) $request->user()->id,
            $validated
        );

        return redirect()
            ->route('posko.stok.index')
            ->with('status', "Barang masuk ({$trx->kode_transaksi}) berhasil dicatat dan stok posko telah diperbarui.");
    }

    public function storeOutbound(Request $request): RedirectResponse
    {
        Gate::authorize('create', LogistikTransaction::class);

        $validated = $request->validate([
            'id_item_logistik' => ['required', 'exists:logistik_items,id'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'sumber_atau_tujuan' => ['required', 'string', 'max:255'],
            'tanggal_transaksi' => ['required', 'date'],
            'keterangan' => ['nullable', 'string'],
            'bukti_foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_public_audit' => ['nullable', 'boolean'],
        ], [
            'id_item_logistik.required' => 'Jenis barang logistik wajib dipilih.',
            'jumlah.min' => 'Jumlah distribusi keluar minimal 1 unit.',
            'sumber_atau_tujuan.required' => 'Tujuan distribusi (dapur umum / KK penerima) wajib diisi.',
            'tanggal_transaksi.required' => 'Tanggal distribusi wajib diisi.',
            'bukti_foto.image' => 'Bukti foto harus berupa file gambar (JPG, PNG, WEBP).',
            'bukti_foto.max' => 'Ukuran bukti foto maksimal 2 MB.',
        ]);

        if ($request->hasFile('bukti_foto')) {
            $validated['bukti_foto'] = $request->file('bukti_foto')->store('bukti-transaksi', 'public');
        }

        $validated['is_public_audit'] = $request->boolean('is_public_audit');

        $trx = $this->stockService->catatTransaksiKeluar(
            (int) $request->user()->id_posko,
            (int) $request->user()->id,
            $validated
        );

        return redirect()
            ->route('posko.stok.index')
            ->with('status', "Distribusi barang keluar ({$trx->kode_transaksi}) berhasil dicatat.");
    }
}
