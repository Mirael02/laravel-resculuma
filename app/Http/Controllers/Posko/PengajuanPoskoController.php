<?php

namespace App\Http\Controllers\Posko;

use App\Http\Controllers\Controller;
use App\Models\Bencana;
use App\Models\Posko;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PengajuanPoskoController extends Controller
{
    public function create(): View
    {
        $user = request()->user();

        abort_unless($user->isAdminPosko(), 403);
        abort_if($user->id_posko !== null, 403, 'Akun Anda sudah ditugaskan ke Posko.');

        $sudahMengajukan = Posko::where('diajukan_oleh', $user->id)
            ->where('status_verifikasi', 'menunggu')
            ->exists();

        $daftarBencana = Bencana::where('is_active', true)
            ->orderByDesc('tanggal_mulai')
            ->get(['id', 'nama_bencana']);

        return view('posko.pengajuan.create', compact('sudahMengajukan', 'daftarBencana'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->isAdminPosko(), 403);
        abort_if($user->id_posko !== null, 403, 'Akun Anda sudah ditugaskan ke Posko.');

        if (Posko::where('diajukan_oleh', $user->id)
            ->where('status_verifikasi', 'menunggu')
            ->exists()) {
            return back()->withErrors([
                'pengajuan' => 'Anda masih memiliki pengajuan Posko yang menunggu pemeriksaan Super Admin.',
            ]);
        }

        $validated = $request->validate([
            'id_bencana' => ['required', 'exists:bencana,id'],
            'nama_posko' => ['required', 'string', 'max:255'],
            'jenis_posko' => ['required', 'in:utama,pengungsian,kesehatan,logistik'],
            'kecamatan' => ['required', 'string', 'max:100'],
            'desa' => ['required', 'string', 'max:100'],
            'alamat_lengkap' => ['required', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'kapasitas_maks' => ['required', 'integer', 'min:1'],
            'nama_koordinator' => ['required', 'string', 'max:255'],
            'no_hp_koordinator' => ['required', 'string', 'max:20'],
        ]);

        abort_unless(
            Bencana::whereKey($validated['id_bencana'])->where('is_active', true)->exists(),
            422,
            'Bencana yang dipilih tidak sedang aktif.'
        );

        do {
            $kodePosko = 'PSK-' . now()->format('ymd') . '-' . Str::upper(Str::random(5));
        } while (Posko::where('kode_posko', $kodePosko)->exists());

        Posko::create([
            ...$validated,
            'diajukan_oleh' => $user->id,
            'verified_by' => null,
            'kode_posko' => $kodePosko,
            'status_verifikasi' => 'menunggu',
            'status_operasional' => 'tidak_aktif',
            'verified_at' => null,
            'catatan_verifikasi' => null,
        ]);

        return redirect()
            ->route('posko.dashboard')
            ->with('status', 'Pengajuan Posko berhasil dikirim dan sedang menunggu pemeriksaan Super Admin.');
    }
}
