<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin dan panitia hanya boleh berada di area masing-masing.
 * Halaman pelanggan (beranda, event, toko, dompet, checkout, vote) dialihkan ke dashboard mereka.
 */
class KeepStaffInArea
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user?->isStaff()) {
            return $next($request);
        }

        $area = $user->isAdmin() ? 'admin.*' : 'panitia.*';
        if ($request->routeIs($area, 'logout')) {
            return $next($request);
        }

        if (! $request->isMethod('GET') || $request->expectsJson()) {
            abort(403, 'Akun staf tidak bisa memakai fitur pelanggan.');
        }

        return redirect($user->homeRoute());
    }
}
