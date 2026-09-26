<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recorrido extends Model
{
    use HasFactory;

    protected $table = 'recorridos';

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'programacion_id',
        'fecha_ejecucion',
        'estado',
        'hora_inicio_real',
        'hora_fin_real',
        'conductor_id',
        'ayudante_id',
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

    public function programacion(): BelongsTo
    {
        return $this->belongsTo(Programacion::class, 'programacion_id');
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'conductor_id', 'id')->withTrashed();
    }

    public function ayudante(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'ayudante_id', 'id')->withTrashed();
    }

    public function coordenadas(): HasMany
    {
        return $this->hasMany(CoordenadaRecorrido::class, 'recorrido_id');
    }
}
