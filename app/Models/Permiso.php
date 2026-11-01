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
     * Los módulos del panel, con el mismo texto que ve el usuario en el menú lateral
     * (ver $modulosSidebar en layouts/panel.blade.php).
     *
     * @var array<string, string>
     */
    public const MODULOS = [
        'vehiculos' => 'Vehículos',
        'personal' => 'Personal',
        'zonas' => 'Zonas',
        'programaciones' => 'Programación',
        'cambios' => 'Cambios',
        'turnos' => 'Turnos',
        'feriados' => 'Feriados',
        'recorridos' => 'Recorridos',
        'usuarios-roles' => 'Usuarios',
    ];

    protected $fillable = ['modulo', 'accion'];

    public function funciones(): BelongsToMany
    {
        return $this->belongsToMany(Funcion::class, 'funcion_permiso');
    }
}
