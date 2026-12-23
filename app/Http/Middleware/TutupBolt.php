<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Halaman publik bawaan Bolt mendaftar semua kuesioner, jadi seluruhnya ditutup. */
class TutupBolt
{
    public function handle(Request $request, Closure $next): Response
    {
        abort(404);
    }
}
