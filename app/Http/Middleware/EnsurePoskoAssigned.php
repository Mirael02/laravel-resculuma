<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePoskoAssigned
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->id_posko) {
            if (! $request->isMethod('GET')) {
                abort(403, 'Akun Anda belum ditugaskan ke Posko yang disetujui.');
            }

            return redirect()
                ->route('posko.pengajuan.create')
                ->with('status', 'Akun Anda belum terhubung dengan Posko yang disetujui. Silakan ajukan Posko terlebih dahulu.');
        }

        return $next($request);
    }
}
