<?php

namespace App\Http\Controllers\Posko;

use App\Http\Controllers\Controller;
use App\Models\LogistikItem;
use App\Models\LogistikRequest;
use App\Models\Posko;
use App\Models\PoskoStock;
use App\Services\LogistikRequestService;
use App\Services\LogistikStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RequestLogistikController extends Controller
{
    public const SUMBER_PENGADAAN_OPTIONS = [
        'bpbd' => 'Gudang Logistik BPBD',
        'posko_lain' => 'Redistribusi Posko Lain',
        'donatur' => 'Alokasi Donatur',
    ];

    public const URGENSI_OPTIONS = [
        'darurat' => 'Darurat (Stok Habis / Kritis)',
        'tinggi' => 'Tinggi (Stok Menipis)',
        'sedang' => 'Sedang (Antisipasi Kebutuhan)',
        'rendah' => 'Rendah (Penambahan Cadangan)',
    ];

    public function __construct(
        private readonly LogistikRequestService $requestService,
        private readonly LogistikStockService $stockService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', LogistikRequest::class);

        $idPosko = (int) $request->user()->id_posko;

        // Ambil stok posko yang berstatus kritis atau menipis sebagai pemicu pengajuan cepat
        $stokPerluRestock = PoskoStock::with('item.kategori')
            ->whereIn('status_stok', ['kritis', 'menipis'])
            ->orderByRaw("CASE status_stok WHEN 'kritis' THEN 1 WHEN 'menipis' THEN 2 ELSE 3 END")
            ->get()
            ->map(function (PoskoStock $stok) use ($idPosko) {
                if ($stok->item) {
                    $kalkulasi = $this->stockService->hitungStatusStok(
                        $idPosko,
                        $stok->item,
                        $stok->jumlah_tersedia,
                        $stok->ambang_batas_kritis
                    );
                    $targetAman = max(($kalkulasi['batas_kritis_efektif'] * 2) + 5, $stok->ambang_batas_kritis * 2);
                    $stok->saran_jumlah_request = max(1, $targetAman - $stok->jumlah_tersedia);
                    $stok->kalkulasi = $kalkulasi;
                } else {
                    $stok->saran_jumlah_request = 10;
                    $stok->kalkulasi = null;
                }

                return $stok;
            });

        $daftarRequest = LogistikRequest::with(['item.kategori', 'sumberPosko', 'pemohon', 'penyetuju'])
            ->where('id_pemohon_posko', $idPosko)
            ->latest('created_at')
            ->paginate(10);

        $daftarItem = LogistikItem::with('kategori')
            ->orderBy('nama_barang')
            ->get();

        $poskoLain = Posko::where('id', '!=', $idPosko)
            ->where('status_operasional', 'aktif')
            ->orderBy('nama_posko')
            ->get(['id', 'kode_posko', 'nama_posko', 'kecamatan']);

        $sumberOptions = self::SUMBER_PENGADAAN_OPTIONS;
        $urgensiOptions = self::URGENSI_OPTIONS;

        return view('posko.request-logistik.index', compact(
            'stokPerluRestock',
            'daftarRequest',
            'daftarItem',
            'poskoLain',
            'sumberOptions',
            'urgensiOptions'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', LogistikRequest::class);

        $validated = $request->validate([
            'id_item_logistik' => ['required', 'exists:logistik_items,id'],
            'jumlah_diminta' => ['required', 'integer', 'min:1'],
            'sumber_pengadaan' => ['required', Rule::in(array_keys(self::SUMBER_PENGADAAN_OPTIONS))],
            'id_sumber_posko' => ['nullable', 'exists:posko,id'],
            'tingkat_urgensi' => ['required', Rule::in(array_keys(self::URGENSI_OPTIONS))],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'id_item_logistik.required' => 'Jenis barang logistik wajib dipilih.',
            'jumlah_diminta.min' => 'Jumlah barang yang diminta minimal 1 unit.',
            'sumber_pengadaan.in' => 'Sumber pengadaan tidak valid.',
            'tingkat_urgensi.in' => 'Tingkat urgensi tidak valid.',
        ]);

        $req = $this->requestService->ajukanRequest(
            (int) $request->user()->id_posko,
            (int) $request->user()->id,
            $validated
        );

        return redirect()
            ->route('posko.request-logistik.index')
            ->with('status', "Permintaan logistik ({$req->kode_request}) berhasil dikirim ke Super Admin BPBD.");
    }

    public function terima(Request $request, LogistikRequest $logistikRequest): RedirectResponse
    {
        Gate::authorize('confirmReceipt', $logistikRequest);

        $req = $this->requestService->konfirmasiPenerimaan(
            $logistikRequest,
            (int) $request->user()->id_posko,
            (int) $request->user()->id
        );

        return redirect()
            ->route('posko.request-logistik.index')
            ->with('status', "Penerimaan logistik ({$req->kode_request}) telah dikonfirmasi dan stok posko otomatis bertambah.");
    }
}
