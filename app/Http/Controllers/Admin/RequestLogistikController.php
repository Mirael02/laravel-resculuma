<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogistikRequest;
use App\Models\Posko;
use App\Models\PoskoStock;
use App\Services\LogistikRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RequestLogistikController extends Controller
{
    public function __construct(
        private readonly LogistikRequestService $requestService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', LogistikRequest::class);

        $query = LogistikRequest::with([
            'poskoPemohon',
            'sumberPosko',
            'item.kategori',
            'pemohon',
            'penyetuju',
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('tingkat_urgensi')) {
            $query->where('tingkat_urgensi', $request->input('tingkat_urgensi'));
        }

        $daftarRequest = $query
            ->orderByRaw("CASE status WHEN 'menunggu' THEN 1 WHEN 'disetujui' THEN 2 WHEN 'ditindaklanjuti' THEN 3 WHEN 'dipenuhi' THEN 4 ELSE 5 END")
            ->orderByRaw("CASE tingkat_urgensi WHEN 'darurat' THEN 1 WHEN 'tinggi' THEN 2 WHEN 'sedang' THEN 3 ELSE 4 END")
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        // Daftar stok berstatus 'aman' di seluruh posko sebagai referensi redistribusi antar-posko
        $stokSurplusPosko = PoskoStock::with(['posko', 'item'])
            ->where('status_stok', 'aman')
            ->where('jumlah_tersedia', '>', 0)
            ->get()
            ->groupBy('id_item_logistik');

        $daftarPosko = Posko::where('status_operasional', 'aktif')
            ->orderBy('nama_posko')
            ->get(['id', 'kode_posko', 'nama_posko', 'kecamatan']);

        $statistik = [
            'menunggu' => LogistikRequest::where('status', 'menunggu')->count(),
            'darurat' => LogistikRequest::whereIn('status', ['menunggu', 'disetujui', 'ditindaklanjuti'])
                ->where('tingkat_urgensi', 'darurat')
                ->count(),
            'dalam_pengiriman' => LogistikRequest::whereIn('status', ['disetujui', 'ditindaklanjuti'])->count(),
            'dipenuhi' => LogistikRequest::where('status', 'dipenuhi')->count(),
        ];

        return view('admin.request-logistik.index', compact(
            'daftarRequest',
            'stokSurplusPosko',
            'daftarPosko',
            'statistik'
        ));
    }

    public function proses(Request $request, LogistikRequest $logistikRequest): RedirectResponse
    {
        Gate::authorize('approve', $logistikRequest);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['disetujui', 'ditindaklanjuti', 'ditolak'])],
            'jumlah_disetujui' => ['nullable', 'integer', 'min:0'],
            'sumber_pengadaan' => ['nullable', Rule::in(['bpbd', 'posko_lain', 'donatur'])],
            'id_sumber_posko' => ['nullable', 'exists:posko,id'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'status.in' => 'Status keputusan tidak valid.',
            'jumlah_disetujui.integer' => 'Jumlah disetujui harus berupa angka bulat.',
        ]);

        $updated = $this->requestService->prosesPersetujuan(
            $logistikRequest,
            (int) $request->user()->id,
            $validated
        );

        return redirect()
            ->route('admin.request-logistik.index')
            ->with('status', "Pengajuan {$updated->kode_request} berhasil diperbarui ke status: {$updated->status}.");
    }
}
