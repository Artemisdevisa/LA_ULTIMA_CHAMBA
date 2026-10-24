<?php

namespace App\Models;

use Database\Factories\GrupoPersonalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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

    public function ayudantes(): BelongsToMany
    {
        return $this->belongsToMany(Personal::class, 'ayudante_grupo_personal', 'grupo_personal_id', 'personal_id')->withTrashed();
    }
}
