<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JusMiddleware
{
    /**
     * Accès réservé au responsable de la production des jus (et à l'admin).
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && in_array(auth()->user()->role, ['jus', 'admin'], true)) {
            return $next($request);
        }

        abort(403, 'Accès non autorisé à la production des jus.');
    }
}
