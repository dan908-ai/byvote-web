<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        $allowed = match ($role) {
            'admin' => $user?->isAdmin(),
            'panitia' => $user?->isPanitia(),
            default => false,
        };

        abort_unless($allowed, 403, 'Halaman ini khusus '.$role.'.');

        return $next($request);
    }
}
