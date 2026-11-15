<?php

namespace App\Models;

use Database\Factories\FuncionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Funcion extends Model
{
    /** @use HasFactory<FuncionFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'funciones';

    protected $fillable = ['nombre', 'descripcion', 'es_predefinida', 'acceso_app', 'acceso_panel', 'requiere_cuenta', 'activo'];

    protected function casts(): array
    {
        return [
            'es_predefinida' => 'boolean',
            'acceso_app' => 'boolean',
            'acceso_panel' => 'boolean',
            'requiere_cuenta' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function personal(): HasMany
    {
        return $this->hasMany(Personal::class);
    }

    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'funcion_permiso');
    }

    /**
     * Una función sin permisos configurados no entra a nada: hay que asignárselos a propósito
     * desde Gestión de Usuarios → Funciones y Permisos.
     */
    public function tienePermiso(string $modulo, string $accion): bool
    {
        return $this->permisos->contains(fn (Permiso $permiso) => $permiso->modulo === $modulo && $permiso->accion === $accion);
    }

    /**
     * Las claves "modulo.accion" que tiene esta función, para mandarlas al navegador y que
     * los botones que no puede usar salgan deshabilitados, no solo bloqueados en el servidor.
     *
     * @return list<string>
     */
    public function clavesDePermisos(): array
    {
        return $this->permisos->map(fn (Permiso $permiso) => "{$permiso->modulo}.{$permiso->accion}")->all();
    }
}
