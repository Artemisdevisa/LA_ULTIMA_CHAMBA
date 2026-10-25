<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\FeriadoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property Carbon $fecha
 * @property string $descripcion
 * @property bool $activo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Feriado extends Model
{
    /** @use HasFactory<FeriadoFactory> */
    use HasFactory;

    protected $table = 'feriados';

    protected $fillable = ['fecha', 'descripcion', 'activo'];

    /**
     * Feriados nacionales de fecha fija: 'mes-día' => descripción.
     */
    public const FIJOS = [
        '01-01' => 'Año Nuevo',
        '05-01' => 'Día del Trabajo',
        '06-07' => 'Batalla de Arica y Día de la Bandera',
        '06-29' => 'San Pedro y San Pablo',
        '07-23' => 'Día de la Fuerza Aérea del Perú',
        '07-28' => 'Fiestas Patrias',
        '07-29' => 'Fiestas Patrias',
        '08-06' => 'Batalla de Junín',
        '08-30' => 'Santa Rosa de Lima',
        '10-08' => 'Combate de Angamos',
        '11-01' => 'Día de Todos los Santos',
        '12-08' => 'Inmaculada Concepción',
        '12-09' => 'Batalla de Ayacucho',
        '12-25' => 'Navidad',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date:Y-m-d',
            'activo' => 'boolean',
        ];
    }

    /**
     * Solo los feriados activos cuentan en las validaciones.
     *
     * @param  Builder<Feriado>  $consulta
     */
    public function scopeActivos(Builder $consulta): void
    {
        $consulta->where('activo', true);
    }

    /**
     * Si la fecha es un feriado activo.
     */
    public static function esFeriado(string $fecha): bool
    {
        return static::activos()->whereDate('fecha', $fecha)->exists();
    }

    /**
     * Los feriados activos que caen entre dos fechas (ambas incluidas).
     *
     * @return Collection<int, Feriado>
     */
    public static function activosEntre(string $desde, string $hasta)
    {
        return static::activos()->whereDate('fecha', '>=', $desde)->whereDate('fecha', '<=', $hasta)->orderBy('fecha')->get();
    }

    /**
     * Los feriados nacionales declarados para un año: los de fecha fija más Jueves y Viernes Santo,
     * que cambian cada año con la Pascua.
     *
     * @return array<string, string> fecha (Y-m-d) => descripción
     */
    public static function oficialesDelAnio(int $anio): array
    {
        $feriados = [];

        foreach (self::FIJOS as $mesDia => $descripcion) {
            $feriados["{$anio}-{$mesDia}"] = $descripcion;
        }

        $pascua = self::domingoDePascua($anio);
        $feriados[$pascua->subDays(3)->toDateString()] = 'Jueves Santo';
        $feriados[$pascua->subDays(2)->toDateString()] = 'Viernes Santo';

        ksort($feriados);

        return $feriados;
    }

    /**
     * Agrega los feriados nacionales de un año. Los que ya existen se respetan tal como están.
     *
     * @return int cuántos feriados se agregaron
     */
    public static function cargarOficiales(int $anio): int
    {
        $agregados = 0;

        foreach (self::oficialesDelAnio($anio) as $fecha => $descripcion) {
            $feriado = static::firstOrCreate(['fecha' => $fecha], ['descripcion' => $descripcion, 'activo' => true]);
            $agregados += $feriado->wasRecentlyCreated ? 1 : 0;
        }

        return $agregados;
    }

    /**
     * Domingo de Pascua (calendario gregoriano, algoritmo de Gauss/Meeus).
     */
    private static function domingoDePascua(int $anio): CarbonImmutable
    {
        $a = $anio % 19;
        $b = intdiv($anio, 100);
        $c = $anio % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $mes = intdiv($h + $l - 7 * $m + 114, 31);
        $dia = (($h + $l - 7 * $m + 114) % 31) + 1;

        return CarbonImmutable::create($anio, $mes, $dia)->startOfDay();
    }
}
