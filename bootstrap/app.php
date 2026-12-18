
<?php

use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\EnsurePoskoAssigned;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . "/../routes/web.php",
        commands: __DIR__ . "/../routes/console.php",
        health: "/up",
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Tambahan untuk Cloudflare Tunnel / HTTPS Proxy
        $middleware->trustProxies(at: '*');

        $middleware->validateCsrfTokens(except: ['webhooks/meta/whatsapp']);

        $middleware->alias([
            "role" => RoleMiddleware::class,
            "posko.assigned" => EnsurePoskoAssigned::class,
        ]);

        $middleware->redirectUsersTo(function (Request $request): string {
            $user = Auth::user();

            return match ($user?->role) {
                "super_admin" => route("admin.dashboard"),
                "admin_posko" => route("posko.dashboard"),
                default => route("home"),
            };
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is("api/*") ||
                $request->expectsJson(),
        );
    })
    ->create();
