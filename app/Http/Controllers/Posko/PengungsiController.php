<?php

namespace App\Http\Controllers\Posko;

use App\Http\Controllers\Controller;
use App\Models\Pengungsi;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use App\Services\LogistikStockService;

class PengungsiController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Pengungsi::class);

        // Otomatis tersaring berdasarkan id_posko petugas yang login via PoskoScope
        $daftarPengungsi = Pengungsi::latest('tanggal_masuk')->paginate(15);

        return view('posko.pengungsi.index', compact('daftarPengungsi'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Pengungsi::class);

        $validated = $request->validate([
            'nik' => ['required', 'digits:16'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['required', 'in:laki_laki,perempuan'],
            'usia' => ['required', 'integer', 'min:0', 'max:130'],
            'desa_asal' => ['required', 'string', 'max:100'],
            'kecamatan_asal' => ['required', 'string', 'max:100'],
            'kelompok_rentan' => ['required', 'in:balita,ibu_hamil,lansia'],
            'kebutuhan_khusus' => ['nullable', 'string'],
            'tanggal_masuk' => ['required', 'date'],
        ]);

        // id_posko otomatis diisi oleh trait BelongsToPosko dari auth()->user()->id_posko
        Pengungsi::create([
            ...$validated,
            'recorded_by' => $request->user()->id,
            'status_pengungsi' => 'terdaftar',
        ]);

        app(LogistikStockService::class)->sinkronkanSemuaStokPosko((int) $request->user()->id_posko);

        return back()->with('status', 'Data pengungsi berhasil ditambahkan ke posko Anda.');
    }

    public function update(Request $request, Pengungsi $pengungsi): Response
    {
        // Memblokir jika mencoba mengubah data pengungsi posko lain
        Gate::authorize('update', $pengungsi);

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'usia' => ['required', 'integer', 'min:0', 'max:130'],
            'kelompok_rentan' => ['required', 'in:balita,ibu_hamil,lansia'],
            'kebutuhan_khusus' => ['nullable', 'string'],
            'status_pengungsi' => ['required', 'in:terdaftar,pindah_posko,kembali,selesai'],
            'tanggal_masuk' => ['required', 'date'],
            'tanggal_keluar' => ['nullable', 'date'],
        ]);

        $pengungsi->update($validated);
        app(LogistikStockService::class)->sinkronkanSemuaStokPosko((int) $pengungsi->id_posko);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data pengungsi berhasil diperbarui.',
                'pengungsi' => [
                    'id' => $pengungsi->id,
                    'nama_lengkap' => $pengungsi->nama_lengkap,
                    'usia' => $pengungsi->usia,
                    'kelompok_rentan' => $pengungsi->kelompok_rentan,
                    'kebutuhan_khusus' => $pengungsi->kebutuhan_khusus,
                    'status_pengungsi' => $pengungsi->status_pengungsi,
                    'tanggal_masuk' => $pengungsi->tanggal_masuk?->format('Y-m-d'),
                    'tanggal_keluar' => $pengungsi->tanggal_keluar?->format('Y-m-d'),
                ],
            ]);
        }

        return back()->with('status', 'Data pengungsi berhasil diperbarui.');
    }

    public function destroy(Pengungsi $pengungsi): RedirectResponse
    {
        Gate::authorize('delete', $pengungsi);

        $idPosko = (int) $pengungsi->id_posko;
        $pengungsi->delete();
        app(LogistikStockService::class)->sinkronkanSemuaStokPosko($idPosko);

        return back()->with('status', 'Data pengungsi dihapus.');
    }
}
