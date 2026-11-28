<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HorarioMantenimiento extends Model
{
    protected $table = 'horarios_mantenimiento';

    protected $fillable = ['mantenimiento_id', 'vehiculo_id', 'responsable_id', 'tipo', 'dia_semana', 'hora_inicio', 'hora_fin'];

    /** @var array<string, string> */
    public const TIPOS = [
        'preventivo' => 'Preventivo',
        'limpieza' => 'Limpieza',
        'reparacion' => 'Reparación',
    ];

    /** @var array<int, string> */
    public const DIAS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    protected function casts(): array
    {
        return [
            'dia_semana' => 'integer',
        ];
    }

    public function mantenimiento(): BelongsTo
    {
        return $this->belongsTo(Mantenimiento::class);
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'responsable_id')->withTrashed();
    }

    public function dias(): HasMany
    {
        return $this->hasMany(DiaMantenimiento::class);
    }

    /**
     * Crea los días que faltan y borra los que ya no corresponden.
     */
    public function generarDias(): void
    {
        $fechas = $this->mantenimiento->fechasDelDia($this->dia_semana);

        $this->dias()->whereNotIn('fecha', $fechas)->get()->each->delete();

        foreach ($fechas as $fecha) {
            $this->dias()->firstOrCreate(['fecha' => $fecha]);
        }
    }   
}
