<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Programacion extends Model
{
    use HasFactory;

    protected $table = 'programaciones';

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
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
            'fecha_inicio' => 'date:Y-m-d',
            'fecha_termino' => 'date:Y-m-d',
            'creado_en' => 'datetime',
            'actualizado_en' => 'datetime',
        ];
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

    public function ayudante(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'ayudante_id', 'id')->withTrashed();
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
