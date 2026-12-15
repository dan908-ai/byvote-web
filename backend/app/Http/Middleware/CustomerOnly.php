<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Admin dan panitia punya area sendiri; fitur pelanggan (vote, checkout, dompet) ditolak. */
class CustomerOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user()?->isStaff(), 403, 'Akun staf tidak bisa memakai fitur pelanggan.');

        return $next($request);
    }
}
