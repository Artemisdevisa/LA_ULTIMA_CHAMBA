<?php

namespace App\Http\Middleware;

use App\Models\Permiso;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Filtra cada ruta del panel según los permisos de la Función de quien inició sesión.
 * El módulo sale del nombre de la ruta (p. ej. "panel.personal.contratos.index" → "personal");
 * la acción sale del verbo HTTP. Una ruta que no pertenece a ningún módulo conocido (el
 * dashboard, por ejemplo) se deja pasar: solo se restringe lo que está en Permiso::MODULOS.
 */
class VerificarPermiso
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $modulo = $this->moduloDeLaRuta($request->route()?->getName());

        if ($modulo === null) {
            return $next($request);
        }

        $accion = $this->accionDelVerbo($request->method());

        abort_unless(
            $request->user('personal')?->tienePermiso($modulo, $accion) ?? false,
            403,
            'Tu función no tiene permiso para esto.',
        );

        return $next($request);
    }

    private function moduloDeLaRuta(?string $nombreRuta): ?string
    {
        if (! $nombreRuta) {
            return null;
        }

        foreach (array_keys(Permiso::MODULOS) as $modulo) {
            if (str_starts_with($nombreRuta, "panel.{$modulo}.")) {
                return $modulo;
            }
        }

        return null;
    }

    private function accionDelVerbo(string $metodo): string
    {
        return match ($metodo) {
            'POST' => Permiso::ACCION_CREAR,
            'PUT', 'PATCH' => Permiso::ACCION_EDITAR,
            'DELETE' => Permiso::ACCION_ELIMINAR,
            default => Permiso::ACCION_VER,
        };
    }
}
