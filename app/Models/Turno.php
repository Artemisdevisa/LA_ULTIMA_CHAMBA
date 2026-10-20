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

    private static function aMinutos(string $hora): int
    {
        [$horas, $minutos] = array_pad(explode(':', $hora), 2, 0);

        return (int) $horas * 60 + (int) $minutos;
    }

    public function programaciones(): HasMany
    {
        return $this->hasMany(Programacion::class, 'turno_id');
    }
}
