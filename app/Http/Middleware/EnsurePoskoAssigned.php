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
            abort(403, 'Akun Anda belum ditugaskan ke Posko yang disetujui.');
        }

        return $next($request);
    }
}
