<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriLogistik;
use App\Models\LogistikItem;
use App\Services\LogistikStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LogistikItemController extends Controller
{
    public const TARGET_KELOMPOK_OPTIONS = [
        'balita' => 'Balita',
        'ibu_hamil' => 'Ibu Hamil',
        'lansia' => 'Lansia',
    ];

    public function index(Request $request): View
    {
        $query = LogistikItem::with('kategori');

        if ($request->filled('search')) {
            $search = $request->string('search')->trim();
            $query->where(function ($q) use ($search) {
                $q->where('kode_barang', 'ilike', "%{$search}%")
                    ->orWhere('nama_barang', 'ilike', "%{$search}%")
                    ->orWhere('satuan', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('id_kategori')) {
            $query->where('id_kategori', $request->integer('id_kategori'));
        }

        if ($request->filled('target_kelompok')) {
            $query->where('target_kelompok', $request->input('target_kelompok'));
        }

        $daftarItem = $query->orderBy('kode_barang')
            ->paginate(15)
            ->withQueryString();

        $daftarKategori = KategoriLogistik::orderBy('nama_kategori')->get(['id', 'nama_kategori']);
        $targetKelompokOptions = self::TARGET_KELOMPOK_OPTIONS;

        return view('admin.logistik.items.index', compact(
            'daftarItem',
            'daftarKategori',
            'targetKelompokOptions'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_kategori' => ['required', 'exists:kategori_logistik,id'],
            'kode_barang' => ['required', 'string', 'max:50', 'unique:logistik_items,kode_barang'],
            'nama_barang' => ['required', 'string', 'max:255'],
            'satuan' => ['required', 'string', 'max:50'],
            'standar_kebutuhan_per_jiwa' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'target_kelompok' => ['required', Rule::in(array_keys(self::TARGET_KELOMPOK_OPTIONS))],
        ], [
            'id_kategori.required' => 'Kategori logistik wajib dipilih.',
            'kode_barang.required' => 'Kode barang wajib diisi.',
            'kode_barang.unique' => 'Kode barang sudah digunakan oleh item lain.',
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'satuan.required' => 'Satuan barang wajib diisi.',
            'standar_kebutuhan_per_jiwa.required' => 'Standar kebutuhan per jiwa wajib diisi.',
            'standar_kebutuhan_per_jiwa.min' => 'Standar kebutuhan per jiwa minimal 0.01.',
            'target_kelompok.in' => 'Target kelompok rentan tidak valid.',
        ]);

        $validated['kode_barang'] = strtoupper(trim($validated['kode_barang']));

        LogistikItem::create($validated);

        return redirect()
            ->route('admin.logistik-items.index')
            ->with('status', "Jenis barang \"{$validated['nama_barang']}\" berhasil ditambahkan.");
    }

    public function update(Request $request, LogistikItem $logistikItem): RedirectResponse
    {
        $validated = $request->validate([
            'id_kategori' => ['required', 'exists:kategori_logistik,id'],
            'kode_barang' => [
                'required',
                'string',
                'max:50',
                Rule::unique('logistik_items', 'kode_barang')->ignore($logistikItem->id),
            ],
            'nama_barang' => ['required', 'string', 'max:255'],
            'satuan' => ['required', 'string', 'max:50'],
            'standar_kebutuhan_per_jiwa' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'target_kelompok' => ['required', Rule::in(array_keys(self::TARGET_KELOMPOK_OPTIONS))],
        ], [
            'kode_barang.unique' => 'Kode barang sudah digunakan oleh item lain.',
            'standar_kebutuhan_per_jiwa.min' => 'Standar kebutuhan per jiwa minimal 0.01.',
            'target_kelompok.in' => 'Target kelompok rentan tidak valid.',
        ]);

        $validated['kode_barang'] = strtoupper(trim($validated['kode_barang']));

        $logistikItem->update($validated);
        app(LogistikStockService::class)->sinkronkanStokItemSemuaPosko($logistikItem->fresh());

        return redirect()
            ->route('admin.logistik-items.index')
            ->with('status', "Jenis barang \"{$logistikItem->nama_barang}\" berhasil diperbarui dan status stok di seluruh posko disinkronkan.");
    }

    public function destroy(LogistikItem $logistikItem): RedirectResponse
    {
        $sudahDigunakan = DB::table('posko_stocks')->where('id_item_logistik', $logistikItem->id)->exists()
            || DB::table('logistik_transactions')->where('id_item_logistik', $logistikItem->id)->exists()
            || DB::table('logistik_request')->where('id_item_logistik', $logistikItem->id)->exists();

        if ($sudahDigunakan) {
            return back()->withErrors([
                'delete' => "Barang \"{$logistikItem->nama_barang}\" tidak dapat dihapus karena sudah tercatat pada stok, transaksi, atau permintaan logistik posko.",
            ]);
        }

        $nama = $logistikItem->nama_barang;
        $logistikItem->delete();

        return redirect()
            ->route('admin.logistik-items.index')
            ->with('status', "Jenis barang \"{$nama}\" berhasil dihapus.");
    }
}
