<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permiso extends Model
{
    public const ACCION_VER = 'ver';

    public const ACCION_CREAR = 'crear';

    public const ACCION_EDITAR = 'editar';

    public const ACCION_ELIMINAR = 'eliminar';

    /** @var list<string> */
    public const ACCIONES = [self::ACCION_VER, self::ACCION_CREAR, self::ACCION_EDITAR, self::ACCION_ELIMINAR];

    /**
     * Un módulo por cada pantalla real del panel (no por tarjeta del menú: "Personal" o
     * "Vehículos" del menú tienen varias pantallas adentro, y cada una se permisa aparte).
     * "grupo" es solo para agruparlas visualmente en la pantalla de permisos.
     *
     * @var array<string, array{grupo: string, etiqueta: string, icono: string}>
     */
    public const MODULOS = [
        'vehiculos-colores' => ['grupo' => 'Gestión de Vehículos', 'etiqueta' => 'Colores', 'icono' => 'bi-palette'],
        'vehiculos-marcas' => ['grupo' => 'Gestión de Vehículos', 'etiqueta' => 'Marcas', 'icono' => 'bi-tag'],
        'vehiculos-modelos' => ['grupo' => 'Gestión de Vehículos', 'etiqueta' => 'Modelos', 'icono' => 'bi-car-front'],
        'vehiculos-tipos' => ['grupo' => 'Gestión de Vehículos', 'etiqueta' => 'Tipos de Vehículos', 'icono' => 'bi-diagram-3'],
        'vehiculos-listado' => ['grupo' => 'Gestión de Vehículos', 'etiqueta' => 'Vehículos', 'icono' => 'bi-truck'],

        'personal-funciones' => ['grupo' => 'Gestión de Personal', 'etiqueta' => 'Tipos de Personal', 'icono' => 'bi-person-badge'],
        'personal-listado' => ['grupo' => 'Gestión de Personal', 'etiqueta' => 'Personal', 'icono' => 'bi-people'],
        'personal-contratos' => ['grupo' => 'Gestión de Personal', 'etiqueta' => 'Contratos', 'icono' => 'bi-file-earmark-text'],
        'personal-asistencias' => ['grupo' => 'Gestión de Personal', 'etiqueta' => 'Asistencias', 'icono' => 'bi-calendar-check'],
        'personal-vacaciones' => ['grupo' => 'Gestión de Personal', 'etiqueta' => 'Vacaciones', 'icono' => 'bi-airplane'],

        'turnos' => ['grupo' => 'Gestión de Programación', 'etiqueta' => 'Turnos', 'icono' => 'bi-clock'],
        'zonas-servicio' => ['grupo' => 'Gestión de Programación', 'etiqueta' => 'Zonas', 'icono' => 'bi-geo-alt'],
        'zonas-ubigeo' => ['grupo' => 'Gestión de Programación', 'etiqueta' => 'Ubigeo', 'icono' => 'bi-globe-americas'],
        'feriados' => ['grupo' => 'Gestión de Programación', 'etiqueta' => 'Feriados', 'icono' => 'bi-calendar-event'],
        'grupos-personal' => ['grupo' => 'Gestión de Programación', 'etiqueta' => 'Grupos de Personal', 'icono' => 'bi-diagram-2'],
        'programaciones' => ['grupo' => 'Gestión de Programación', 'etiqueta' => 'Programación', 'icono' => 'bi-calendar3'],
        'recorridos' => ['grupo' => 'Gestión de Programación', 'etiqueta' => 'Recorridos', 'icono' => 'bi-signpost'],

        'cambios-historial' => ['grupo' => 'Gestión de Cambios', 'etiqueta' => 'Historial de Cambios', 'icono' => 'bi-clock-history'],
        'cambios-motivos' => ['grupo' => 'Gestión de Cambios', 'etiqueta' => 'Motivos de Cambio', 'icono' => 'bi-chat-left-text'],

        'usuarios-ciudadanos' => ['grupo' => 'Gestión de Usuarios', 'etiqueta' => 'Ciudadanos', 'icono' => 'bi-person-gear'],
        'usuarios-permisos' => ['grupo' => 'Gestión de Usuarios', 'etiqueta' => 'Funciones y Permisos', 'icono' => 'bi-shield-lock'],
    ];

    /**
     * Qué módulos tiene adentro cada tarjeta del menú lateral: la tarjeta se muestra si la
     * función tiene "ver" en al menos uno. Las claves son las mismas que usa $modulosSidebar
     * en layouts/panel.blade.php.
     *
     * @var array<string, list<string>>
     */
    public const MODULOS_POR_TARJETA_SIDEBAR = [
        'vehiculos' => ['vehiculos-colores', 'vehiculos-marcas', 'vehiculos-modelos', 'vehiculos-tipos', 'vehiculos-listado'],
        'personal' => ['personal-funciones', 'personal-listado', 'personal-contratos', 'personal-asistencias', 'personal-vacaciones', 'grupos-personal'],
        'zonas' => ['zonas-servicio', 'zonas-ubigeo'],
        'programaciones' => ['programaciones'],
        'cambios' => ['cambios-historial', 'cambios-motivos'],
        'turnos' => ['turnos'],
        'feriados' => ['feriados'],
        'recorridos' => ['recorridos'],
        'usuarios-roles' => ['usuarios-ciudadanos', 'usuarios-permisos'],
    ];

    protected $fillable = ['modulo', 'accion'];

    public function funciones(): BelongsToMany
    {
        return $this->belongsToMany(Funcion::class, 'funcion_permiso');
    }

    /**
     * Crea los 84 permisos (uno por módulo y acción) si todavía no existen. Idempotente:
     * se puede llamar varias veces sin duplicar nada.
     */
    public static function asegurarCatalogo(): void
    {
        if (self::count() === count(self::MODULOS) * count(self::ACCIONES)) {
            return;
        }

        foreach (array_keys(self::MODULOS) as $modulo) {
            foreach (self::ACCIONES as $accion) {
                self::firstOrCreate(['modulo' => $modulo, 'accion' => $accion]);
            }
        }
    }
}
