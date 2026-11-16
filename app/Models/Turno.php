<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Turno extends Model
{
    use HasFactory;

    protected $table = 'turnos';

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'nombre',
        'hora_inicio',
        'hora_fin',
        'descripcion',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'creado_en' => 'datetime',
            'actualizado_en' => 'datetime',
        ];
    }

    public function contieneHora(string $hora): bool
    {
        return $this->hora_inicio <= $this->hora_fin
            ? $hora >= $this->hora_inicio && $hora < $this->hora_fin
            : $hora >= $this->hora_inicio || $hora < $this->hora_fin;
    }

    public function minutosDesdeInicio(string $hora): int
    {
        return (self::aMinutos($hora) - self::aMinutos($this->hora_inicio) + 1440) % 1440;
    }

    /**
     * Dos turnos se solapan si comparten algún minuto del día. Un turno cuyo fin es menor que su
     * inicio cruza la medianoche, así que se parte en dos tramos antes de comparar.
     */
    public static function seSolapan(string $inicioA, string $finA, string $inicioB, string $finB): bool
    {
        foreach (self::tramos($inicioA, $finA) as [$desdeA, $hastaA]) {
            foreach (self::tramos($inicioB, $finB) as [$desdeB, $hastaB]) {
                if ($desdeA < $hastaB && $desdeB < $hastaA) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array<int, array{int, int}>
     */
    private static function tramos(string $inicio, string $fin): array
    {
        $desde = self::aMinutos($inicio);
        $hasta = self::aMinutos($fin);

        return $desde < $hasta ? [[$desde, $hasta]] : [[$desde, 1440], [0, $hasta]];
    }

    private static function aMinutos(string $hora): int
    {
        [$horas, $minutos] = array_pad(explode(':', $hora), 2, 0);

        return (int) $horas * 60 + (int) $minutos;
    }

    public function programaciones(): HasMany
    {
        return $this->hasMany(Programacion::class, 'turno_id');
    }

    public function grupos(): HasMany
    {
        return $this->hasMany(GrupoPersonal::class, 'turno_id');
    }
}
