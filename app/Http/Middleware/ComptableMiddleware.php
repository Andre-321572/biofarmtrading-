<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ComptableMiddleware
{
    /**
     * Accès réservé au comptable (et à l'admin) : bons de sortie, stock de jus,
     * salaires des ouvriers et du personnel.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && in_array(auth()->user()->role, ['comptable', 'admin'], true)) {
            return $next($request);
        }

        abort(403, 'Accès réservé au comptable.');
    }
}
