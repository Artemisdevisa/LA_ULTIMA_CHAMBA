<?php

namespace App\Http\Middleware;

use App\Models\Permiso;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Filtra cada ruta del panel según los permisos de la Función de quien inició sesión.
 * El módulo sale del nombre de la ruta; la acción sale del verbo HTTP. Una ruta que no está
 * en RUTA_A_MODULO (el dashboard, o las pantallas que solo son un menú de tarjetas sin datos)
 * se deja pasar: solo se restringe lo que de verdad tiene una pantalla con permiso propio.
 */
class VerificarPermiso
{
    /**
     * Prefijo del nombre de ruta (sin el punto final) → clave de Permiso::MODULOS. Una ruta
     * "coincide" si su nombre es exactamente el prefijo, o empieza con "{prefijo}.". Varias
     * rutas pueden apuntar al mismo módulo (p. ej. las imágenes de un vehículo son parte de
     * "vehiculos-listado").
     *
     * @var array<string, string>
     */
    private const RUTA_A_MODULO = [
        'panel.vehiculos.colores' => 'vehiculos-colores',
        'panel.vehiculos.marcas' => 'vehiculos-marcas',
        'panel.vehiculos.modelos' => 'vehiculos-modelos',
        'panel.vehiculos.tipos_vehiculos' => 'vehiculos-tipos',
        'panel.vehiculos.imagenes' => 'vehiculos-listado',
        'panel.vehiculos.listado' => 'vehiculos-listado',

        'panel.personal.funciones' => 'personal-funciones',
        'panel.personal.contratos' => 'personal-contratos',
        'panel.personal.vacaciones' => 'personal-vacaciones',
        'panel.personal.asistencias' => 'personal-asistencias',
        'panel.personal.listado' => 'personal-listado',

        'panel.zonas.departamentos' => 'zonas-ubigeo',
        'panel.zonas.provincias' => 'zonas-ubigeo',
        'panel.zonas.distritos' => 'zonas-ubigeo',
        'panel.zonas.zonas-servicio' => 'zonas-servicio',
        'panel.zonas.mapa' => 'zonas-servicio',
        'panel.zonas.explorador' => 'zonas-servicio',

        'panel.cambios.motivos' => 'cambios-motivos',
        'panel.cambios.historial' => 'cambios-historial',
        'panel.cambios.masivo' => 'cambios-historial',
        'panel.cambios.previsualizar-masivo' => 'cambios-historial',

        'panel.usuarios-roles.usuarios' => 'usuarios-ciudadanos',
        'panel.usuarios-roles.personal' => 'usuarios-permisos',
        'panel.usuarios-roles.funciones' => 'usuarios-permisos',

        'panel.turnos' => 'turnos',
        'panel.feriados' => 'feriados',
        'panel.recorridos' => 'recorridos',
        'panel.grupos-personal' => 'grupos-personal',
        'panel.programaciones' => 'programaciones',
        'panel.dashboard' => 'programaciones',
    ];

    /**
     * Pantallas que solo son un menú de tarjetas (sin datos propios): se dejan siempre
     * visibles, para no bloquear la navegación de quien sí puede entrar a algo de adentro.
     *
     * @var list<string>
     */
    private const SIEMPRE_PERMITIDAS = [
        'panel.vehiculos.index',
        'panel.personal.index',
        'panel.zonas.index',
        'panel.cambios.index',
        'panel.usuarios-roles.index',
    ];

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $nombreRuta = $request->route()?->getName();

        if (! $nombreRuta || in_array($nombreRuta, self::SIEMPRE_PERMITIDAS, true)) {
            return $next($request);
        }

        $modulo = $this->moduloDeLaRuta($nombreRuta);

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

    private function moduloDeLaRuta(string $nombreRuta): ?string
    {
        foreach (self::RUTA_A_MODULO as $prefijo => $modulo) {
            if ($nombreRuta === $prefijo || str_starts_with($nombreRuta, "{$prefijo}.")) {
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
