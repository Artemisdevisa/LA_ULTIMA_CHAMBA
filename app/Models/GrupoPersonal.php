<?php

namespace App\Models;

use Database\Factories\GrupoPersonalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

/**
 * Plantilla para crear programaciones más rápido: trae turno, zona, vehículo, días,
 * conductor y ayudantes ya elegidos.
 */
class GrupoPersonal extends Model
{
    /** @use HasFactory<GrupoPersonalFactory> */
    use HasFactory;

    protected $table = 'grupos_personal';

    protected $fillable = [
        'nombre',
        'turno_id',
        'zona_id',
        'vehiculo_id',
        'conductor_id',
        'dias_semana',
        'activo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dias_semana' => 'array',
            'activo' => 'boolean',
        ];
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(Turno::class);
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class);
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class);
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'conductor_id')->withTrashed();
    }

    /**
     * Aquí está la relación con la tabla intermedia ayudante_grupo_personal: guarda los ayudantes del grupo
     * (grupo_personal_id + personal_id). No tiene modelo propio; se maneja desde esta relación, por ejemplo
     * con $grupo->ayudantes()->sync($ids).
     */
    public function ayudantes(): BelongsToMany
    {
        return $this->belongsToMany(Personal::class, 'ayudante_grupo_personal', 'grupo_personal_id', 'personal_id')->withTrashed();
    }

    public function programaciones(): HasMany
    {
        return $this->hasMany(Programacion::class, 'grupo_personal_id');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(HistorialGrupoPersonal::class, 'grupo_personal_id')->latest('id');
    }

    /**
     * Los datos del grupo como texto legible, para comparar antes y después de un cambio.
     *
     * @return array<string, string>
     */
    public function resumenParaHistorial(): array
    {
        $this->unsetRelations()->load(['turno', 'zona', 'vehiculo', 'conductor', 'ayudantes']);

        return [
            'Nombre' => $this->nombre,
            'Turno' => $this->turno?->nombre ?? '—',
            'Zona' => $this->zona?->nombre ?? '—',
            'Vehículo' => $this->vehiculo?->placa ?? '—',
            'Días' => implode(', ', (array) $this->dias_semana) ?: '—',
            'Conductor' => $this->conductor?->nombre_legible ?? '—',
            'Ayudantes' => $this->ayudantes->map->nombre_legible->sort()->implode(', ') ?: '—',
        ];
    }

    /**
     * Deja constancia de lo ocurrido con este grupo, con el usuario que lo hizo.
     *
     * @param  array<string, array{antes: ?string, despues: string}>  $cambios
     */
    public function registrarHistorial(string $accion, ?string $detalle = null, array $cambios = []): void
    {
        $usuario = Auth::user();

        $this->historial()->create([
            'usuario_nombre' => $usuario ? ($usuario->nombre_completo ?? $usuario->name ?? null) : null,
            'accion' => $accion,
            'detalle' => $detalle,
            'cambios' => $cambios ?: null,
        ]);
    }
}
