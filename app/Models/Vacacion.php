<?php

namespace App\Models;

use Database\Factories\VacacionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vacacion extends Model
{
    /** @use HasFactory<VacacionFactory> */
    use HasFactory;

    public const MAXIMO_DIAS_POR_ANIO = 30;

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_APROBADO = 'aprobado';

    public const ESTADO_RECHAZADO = 'rechazado';

    /** Una aprobada que al final no se tomó: devuelve los días al saldo y libera el periodo. */
    public const ESTADO_ANULADO = 'anulado';

    /** @var list<string> */
    public const ESTADOS = [self::ESTADO_PENDIENTE, self::ESTADO_APROBADO, self::ESTADO_RECHAZADO, self::ESTADO_ANULADO];

    protected $table = 'vacaciones';

    protected $fillable = [
        'personal_id', 'estado', 'fecha_solicitud', 'anio',
        'dias_programados', 'dias_pendientes', 'fecha_inicio', 'fecha_fin', 'notas',
    ];

    protected function casts(): array
    {
        return [
            'fecha_solicitud' => 'date:Y-m-d',
            'fecha_inicio' => 'date:Y-m-d',
            'fecha_fin' => 'date:Y-m-d',
        ];
    }

    public function scopeAprobadas(Builder $consulta): Builder
    {
        return $consulta->where('estado', self::ESTADO_APROBADO);
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class)->withTrashed();
    }
}
