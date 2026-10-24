<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AccesoPanelWeb
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $personal = $request->user('personal');

        abort_unless(
            $personal?->activo && $personal->funcion && $personal->puedeEntrarAlPanelWeb(),
            403,
            'Tu cuenta no tiene acceso al panel web.',
        );

        $respuesta = $next($request);
        $respuesta->headers->set('Cache-Control', 'private, no-store');

        return $respuesta;
    }
}
