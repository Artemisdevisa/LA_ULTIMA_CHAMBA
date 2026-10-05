<?php

namespace App\Models;

use Database\Factories\AsistenciaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Asistencia extends Model
{
    /** @use HasFactory<AsistenciaFactory> */
    use HasFactory;

    /** @var list<string> */
    public const ESTADOS = ['presente', 'tardanza', 'ausente'];

    /** @var list<string> */
    public const ESTADOS_MANUALES = ['presente', 'ausente'];

    public const MINUTOS_DE_TOLERANCIA = 10;

    public const TIPO_ENTRADA = 'entrada';

    public const TIPO_SALIDA = 'salida';

    protected $table = 'asistencias';

    protected $fillable = ['personal_id', 'fecha', 'hora_marcado', 'tipo', 'turno_id', 'estado', 'notas'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date:Y-m-d',
        ];
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class)->withTrashed();
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(Turno::class);
    }

    public function scopeEntradasPresentes(Builder $consulta): Builder
    {
        return $consulta->whereIn('estado', ['presente', 'tardanza'])->where('tipo', self::TIPO_ENTRADA);
    }
}
