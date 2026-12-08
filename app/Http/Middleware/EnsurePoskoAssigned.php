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
            return redirect()
                ->route('posko.pengajuan.create')
                ->with('status', 'Akun Anda belum terhubung dengan Posko yang disetujui. Silakan ajukan Posko terlebih dahulu.');
        }

        return $next($request);
    }
}
