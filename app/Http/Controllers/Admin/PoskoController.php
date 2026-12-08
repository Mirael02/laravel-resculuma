<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Posko;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PoskoController extends Controller
{
    public function index(): View
    {
        $daftarPosko = Posko::with(['bencana', 'pemohon'])
            ->latest()
            ->paginate(15);

        return view('admin.posko.index', compact('daftarPosko'));
    }

    public function setujui(Request $request, Posko $posko): RedirectResponse
    {
        if ($posko->status_verifikasi !== 'menunggu') {
            return back()->withErrors(['posko' => 'Pengajuan ini sudah diproses sebelumnya.']);
        }

        $pemohon = $posko->pemohon;

        if (! $pemohon || ! $pemohon->isAdminPosko() || ! $pemohon->is_active || $pemohon->id_posko !== null) {
            return back()->withErrors([
                'posko' => 'Akun pengusul tidak tersedia, tidak aktif, atau sudah ditugaskan ke Posko lain. Periksa penugasan akun sebelum menyetujui.',
            ]);
        }

        $validated = $request->validate([
            'catatan_verifikasi' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $posko, $pemohon, $validated) {
            $posko->update([
                'status_verifikasi' => 'disetujui',
                'status_operasional' => 'aktif',
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? null,
            ]);

            $pemohon->update(['id_posko' => $posko->id]);
        });

        return back()->with('status', "Pengajuan {$posko->nama_posko} disetujui dan akun pengusul telah dihubungkan ke Posko.");
    }

    public function tolak(Request $request, Posko $posko): RedirectResponse
    {
        if ($posko->status_verifikasi !== 'menunggu') {
            return back()->withErrors(['posko' => 'Pengajuan ini sudah diproses sebelumnya.']);
        }

        $validated = $request->validate([
            'catatan_verifikasi' => ['required', 'string', 'max:2000'],
        ], [
            'catatan_verifikasi.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $posko->update([
            'status_verifikasi' => 'ditolak',
            'status_operasional' => 'tidak_aktif',
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
            'catatan_verifikasi' => $validated['catatan_verifikasi'],
        ]);

        return back()->with('status', "Pengajuan {$posko->nama_posko} ditolak. Akun pengusul tetap belum ditugaskan.");
    }
}
