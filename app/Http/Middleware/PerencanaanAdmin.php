<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class PerencanaanAdmin
{
    public function handle(Request $request, Closure $next)
    {
        if (session('perencanaan_role') !== 'Admin Full') {
            abort(403, 'Akses hanya untuk Admin Full.');
        }

        return $next($request);
    }
}