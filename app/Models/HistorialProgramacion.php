<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una línea del historial de cambios de una programación: qué se hizo, quién y cuándo.
 */
class HistorialProgramacion extends Model
{
    protected $table = 'historial_programaciones';

    protected $fillable = ['programacion_id', 'fecha', 'usuario_nombre', 'accion', 'detalle', 'cambios'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'cambios' => 'array',
        ];
    }

    public function programacion(): BelongsTo
    {
        return $this->belongsTo(Programacion::class);
    }
}
