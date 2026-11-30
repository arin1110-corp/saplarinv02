<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class PerencanaanSession
{
    public function handle(Request $request, Closure $next)
    {
        if (!session()->has('user_id')) {
            return redirect('/'); // arahkan ke halaman login SAPLARIN
        }

        return $next($request);
    }
}