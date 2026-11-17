<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recorrido extends Model
{
    use HasFactory;

    protected $table = 'recorridos';

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    /**
     * @var array<int, int>
     */
    public ?array $temporalAyudanteIds = null;

    protected $fillable = [
        'programacion_id',
        'turno_id',
        'vehiculo_id',
        'fecha_ejecucion',
        'estado',
        'hora_inicio_real',
        'hora_fin_real',
        'observacion',
        'conductor_id',
        'ayudantes_finales',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_ejecucion' => 'date:Y-m-d',
            'hora_inicio_real' => 'datetime',
            'hora_fin_real' => 'datetime',
            'creado_en' => 'datetime',
            'actualizado_en' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Un día nuevo trabaja con el turno y el vehículo de su programación, salvo que se indiquen otros
        static::creating(function (Recorrido $recorrido) {
            if ($recorrido->turno_id === null || $recorrido->vehiculo_id === null) {
                $programacion = Programacion::find($recorrido->programacion_id);
                $recorrido->turno_id ??= $programacion?->turno_id;
                $recorrido->vehiculo_id ??= $programacion?->vehiculo_id;
            }
        });

        static::saved(function (Recorrido $recorrido) {
            if ($recorrido->temporalAyudanteIds !== null) {
                $recorrido->ayudantes()->sync($recorrido->temporalAyudanteIds);
                $recorrido->unsetRelation('ayudantes');
            }
        });
    }

    public function programacion(): BelongsTo
    {
        return $this->belongsTo(Programacion::class, 'programacion_id');
    }

    /**
     * Turno de este día: el de la programación, salvo que un cambio individual lo haya modificado.
     */
    public function turno(): BelongsTo
    {
        return $this->belongsTo(Turno::class, 'turno_id');
    }

    /**
     * Vehículo de este día: el de la programación, salvo que un cambio individual lo haya modificado.
     */
    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class, 'vehiculo_id');
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'conductor_id', 'id')->withTrashed();
    }

    public function ayudantes(): BelongsToMany
    {
        return $this->belongsToMany(Personal::class, 'ayudante_recorrido', 'recorrido_id', 'personal_id')->withTrashed();
    }

    /**
     * @param  array<int, int>|int|null  $value
     */
    public function setAyudantesFinalesAttribute(array|int|null $value): void
    {
        $this->temporalAyudanteIds = $value === null ? [] : (array) $value;
    }

    /**
     * Cómo está este día, para comparar antes y después de un cambio individual en el historial.
     *
     * @return array{Turno: string, Vehículo: string, Conductor: string, Ayudantes: string}
     */
    public function resumenParaHistorial(): array
    {
        $this->unsetRelations()->load(['turno', 'vehiculo', 'conductor', 'ayudantes']);

        return [
            'Turno' => $this->turno?->nombre ?? '—',
            'Vehículo' => $this->vehiculo?->placa ?? '—',
            'Conductor' => $this->conductor?->nombre_completo ?? '—',
            'Ayudantes' => $this->ayudantes->map->nombre_completo->sort()->implode(', ') ?: '—',
        ];
    }

    public function coordenadas(): HasMany
    {
        return $this->hasMany(CoordenadaRecorrido::class, 'recorrido_id');
    }

    /**
     * Calificaciones que los ciudadanos de la zona dieron a este recorrido.
     */
    public function resenas(): HasMany
    {
        return $this->hasMany(Resena::class, 'recorrido_id');
    }
}
