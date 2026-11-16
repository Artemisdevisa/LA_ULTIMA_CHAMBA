<?php

namespace App\Http\Middleware;

use App\Models\Personal;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * La app móvil usa tokens de Sanctum para dos tipos de cuenta: el personal (conductor) y los
 * ciudadanos. Este filtro impide que el token de uno use las rutas del otro.
 */
class CuentaMovil
{
    /**
     * @param  Closure(Request): (Response)  $next
     * @param  string  $tipo  "conductor" o "ciudadano"
     */
    public function handle(Request $request, Closure $next, string $tipo): Response
    {
        $usuario = $request->user();

        $permitido = match ($tipo) {
            // Si después de iniciar sesión se desactiva a la persona o a su función, el token deja de servir
            'conductor' => $usuario instanceof Personal && $usuario->activo && $usuario->funcion?->activo && $usuario->funcion->acceso_app,
            'ciudadano' => $usuario instanceof User && $usuario->activo,
            default => false,
        };

        if (! $permitido) {
            return response()->json(['mensaje' => 'Tu cuenta no tiene acceso a esta sección de la app.'], 403);
        }

        return $next($request);
    }
}
