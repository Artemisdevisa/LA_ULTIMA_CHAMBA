<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una línea del historial de cambios de un grupo de personal: qué se hizo, quién y cuándo.
 */
class HistorialGrupoPersonal extends Model
{
    protected $table = 'historial_grupos_personal';

    protected $fillable = ['grupo_personal_id', 'usuario_nombre', 'accion', 'detalle', 'cambios'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cambios' => 'array',
        ];
    }

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(GrupoPersonal::class, 'grupo_personal_id');
    }
}
