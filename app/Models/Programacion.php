<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Programacion extends Model
{
    use HasFactory;

    protected $table = 'programaciones';

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_INICIADO = 'iniciado';

    public const DIAS_SEMANA = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    public ?int $temporalAyudanteId = null;

    protected $fillable = [
        'estado',
        'zona_id',
        'vehiculo_id',
        'conductor_id',
        'ayudante_id',
        'turno_id',
        'dias_semana',
        'fecha_inicio',
        'fecha_termino',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dias_semana' => 'array',
            'fecha_inicio' => 'date:Y-m-d',
            'fecha_termino' => 'date:Y-m-d',
            'creado_en' => 'datetime',
            'actualizado_en' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Programacion $programacion) {
            if ($programacion->temporalAyudanteId !== null) {
                $programacion->ayudantes()->syncWithoutDetaching([$programacion->temporalAyudanteId]);
                $programacion->unsetRelation('ayudantes');
            }
        });
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(Turno::class, 'turno_id');
    }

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
        return $this->belongsToMany(Personal::class, 'ayudante_programacion', 'programacion_id', 'personal_id');
    }

    public function getAyudanteAttribute(): ?Personal
    {
        return $this->relationLoaded('ayudantes')
            ? $this->ayudantes->first()
            : $this->ayudantes()->first();
    }

    public function getAyudanteIdAttribute(): ?int
    {
        return $this->getAyudanteAttribute()?->id;
    }

    public function setAyudanteIdAttribute($value): void
    {
        $this->temporalAyudanteId = $value ? (int) $value : null;
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(Distrito::class, 'zona_id');
    }

    public function recorridos(): HasMany
    {
        return $this->hasMany(Recorrido::class, 'programacion_id');
    }
}
