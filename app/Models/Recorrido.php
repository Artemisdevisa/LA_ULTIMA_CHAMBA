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
