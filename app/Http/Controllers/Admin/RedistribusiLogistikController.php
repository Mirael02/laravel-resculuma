<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LogistikRedistributionExecutionService;
use App\Services\LogistikRedistributionMatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RedistribusiLogistikController extends Controller
{
    public function __construct(
        private readonly LogistikRedistributionMatcher $matcher,
        private readonly LogistikRedistributionExecutionService $executionService
    ) {
    }

    public function index(): View
    {
        $rekomendasi = $this->matcher->buatRekomendasi()
            ->flatMap(fn (array $item) => $item['rekomendasi'])
            ->values();

        return view('admin.redistribusi-logistik.index', compact('rekomendasi'));
    }

    public function jalankan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'item_id' => ['required', 'integer', 'exists:logistik_items,id'],
            'id_posko_pengirim' => ['required', 'integer', 'exists:posko,id'],
            'id_posko_penerima' => ['required', 'integer', 'different:id_posko_pengirim', 'exists:posko,id'],
            'jumlah' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $hasil = $this->executionService->jalankan(
                (int) $validated['item_id'],
                (int) $validated['id_posko_pengirim'],
                (int) $validated['id_posko_penerima'],
                (int) $validated['jumlah'],
                (int) $request->user()->id
            );
        } catch (ValidationException $exception) {
            throw $exception;
        }

        return redirect()
            ->route('admin.redistribusi-logistik.index')
            ->with('status', "Redistribusi berhasil dijalankan. Kode: {$hasil['kode_redistribusi']}.");
    }
}
