<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class PerencanaanOperator
{
    public function handle(Request $request, Closure $next)
    {
        if (session('perencanaan_role') !== 'Operator') {
            abort(403, 'Akses hanya untuk Operator.');
        }

        return $next($request);
    }
}