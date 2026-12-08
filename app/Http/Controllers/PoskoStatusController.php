<?php

namespace App\\Http\\Controllers;

use App\\Models\\Posko;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Validation\\Rule;

class PoskoStatusController extends Controller
{
    public function update(Request $request, int $posko): RedirectResponse
    {
        $user = $request->user();
        $query = Posko::query()->whereKey($posko);

        if ($user->isAdminPosko()) {
            abort_if($user->id_posko === null, 403, 'Akun belum ditugaskan ke Posko.');
            $query->whereKey($user->id_posko);
        } elseif (! $user->isSuperAdmin()) {
            abort(403);
        }

        $target = $query->firstOrFail();

        abort_unless($target->status_verifikasi === 'disetujui', 403, 'Status operasional hanya dapat diubah pada Posko yang telah disetujui.');

        $validated = $request->validate([
            'status_operasional' => [
                'required',
                Rule::in(['aktif', 'butuh_bantuan', 'tidak_aktif']),
            ],
        ]);

        $target->update(['status_operasional' => $validated['status_operasional']]);

        return back()->with('status', 'Status operasional Posko berhasil diperbarui.');
    }
}
