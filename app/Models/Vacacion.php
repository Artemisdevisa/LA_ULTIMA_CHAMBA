<?php

namespace App\Models;

use Database\Factories\VacacionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vacacion extends Model
{
    /** @use HasFactory<VacacionFactory> */
    use HasFactory;

    public const MAXIMO_DIAS_POR_ANIO = 30;

    public const ESTADO_PENDIENTE = 'Pendiente';

    public const ESTADO_APROBADA = 'Aprobada';

    public const ESTADO_RECHAZADA = 'Rechazada';

    public const ESTADOS = [
        self::ESTADO_PENDIENTE,
        self::ESTADO_APROBADA,
        self::ESTADO_RECHAZADA,
    ];

    protected $table = 'vacaciones';

    protected $fillable = [
        'personal_id',
        'anio',
        'dias_programados',
        'dias_pendientes',
        'fecha_inicio',
        'fecha_fin',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date:Y-m-d',
            'fecha_fin' => 'date:Y-m-d',
        ];
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class)->withTrashed();
    }
}
