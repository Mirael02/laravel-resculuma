<?php

namespace App\Http\Controllers\Posko;

use App\Http\Controllers\Controller;
use App\Models\Pengungsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PengungsiController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Pengungsi::class);

        // Otomatis hanya mengambil pengungsi di posko milik user yang login
        $daftarPengungsi = Pengungsi::latest('tanggal_masuk')->paginate(15);

        return view('posko.pengungsi.index', compact('daftarPengungsi'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Pengungsi::class);

        $validated = $request->validate([
            'nik' => ['nullable', 'digits:16'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['required', 'in:laki_laki,perempuan'],
            'usia' => ['required', 'integer', 'min:0', 'max:130'],
            'desa_asal' => ['required', 'string', 'max:100'],
            'kecamatan_asal' => ['required', 'string', 'max:100'],
            'kelompok_rentan' => ['required', 'in:tidak_ada,balita,lansia,ibu_hamil,disabilitas'],
            'kondisi_kesehatan' => ['nullable', 'string'],
            'kebutuhan_khusus' => ['nullable', 'string'],
            'tanggal_masuk' => ['required', 'date'],
        ]);

        // id_posko otomatis diisi oleh trait BelongsToPosko dari auth()->user()->id_posko
        Pengungsi::create([
            ...$validated,
            'recorded_by' => $request->user()->id,
            'status_pengungsi' => 'mengungsi',
        ]);

        return back()->with('status', 'Data pengungsi berhasil ditambahkan ke posko Anda.');
    }

    public function update(Request $request, Pengungsi $pengungsi): RedirectResponse
    {
        // Memblokir jika mencoba mengubah data pengungsi posko lain
        Gate::authorize('update', $pengungsi);

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'usia' => ['required', 'integer', 'min:0', 'max:130'],
            'kelompok_rentan' => ['required', 'in:tidak_ada,balita,lansia,ibu_hamil,disabilitas'],
            'kondisi_kesehatan' => ['nullable', 'string'],
            'kebutuhan_khusus' => ['nullable', 'string'],
            'status_pengungsi' => ['required', 'in:mengungsi,pulang,dirujuk'],
            'tanggal_keluar' => ['nullable', 'date'],
        ]);

        $pengungsi->update($validated);

        return back()->with('status', 'Data pengungsi berhasil diperbarui.');
    }

    public function destroy(Pengungsi $pengungsi): RedirectResponse
    {
        Gate::authorize('delete', $pengungsi);

        $pengungsi->delete();

        return back()->with('status', 'Data pengungsi dihapus.');
    }
}