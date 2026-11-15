<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $distrito_id
 * @property string $nombre
 * @property float $area
 * @property string|null $descripcion
 * @property float $residuos_promedio_kg
 * @property bool $estado
 * @property Carbon|null $creado_en
 * @property Carbon|null $actualizado_en
 * @property-read Distrito|null $distrito
 * @property-read Collection<int, CoordenadasZona> $coordenadas
 */
class Zona extends Model
{
    use HasFactory;

    protected $table = 'zonas';

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'distrito_id',
        'nombre',
        'area',
        'descripcion',
        'residuos_promedio_kg',
        'estado',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'area' => 'float',
            'residuos_promedio_kg' => 'float',
            'estado' => 'boolean',
            'creado_en' => 'datetime',
            'actualizado_en' => 'datetime',
        ];
    }

    public function distrito(): BelongsTo
    {
        return $this->belongsTo(Distrito::class);
    }

    public function coordenadas(): HasMany
    {
        return $this->hasMany(CoordenadasZona::class, 'zona_id');
    }

    public function grupos(): HasMany
    {
        return $this->hasMany(GrupoPersonal::class);
    }

    public function programaciones(): HasMany
    {
        return $this->hasMany(Programacion::class);
    }

    /** Ciudadanos de la app que eligieron esta zona como la suya. */
    public function ciudadanos(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Margen, en metros, dentro del cual dos bordes cuentan como el mismo: así dos zonas pueden compartir
     * un límite sin que se considere que una invade a la otra.
     */
    public const TOLERANCIA_METROS = 1.0;

    /**
     * Si dos perímetros se superponen (comparten superficie). Compartir solo un borde o un vértice no cuenta.
     *
     * Se trabaja en un plano local en metros. Se superponen si algún borde de uno cruza de verdad a un borde
     * del otro, o si un punto de uno (vértices, mitad de cada borde o su centro) cae dentro del otro.
     *
     * @param  array<int, array{0: float|int|string, 1: float|int|string}>  $a  puntos [lat, lng]
     * @param  array<int, array{0: float|int|string, 1: float|int|string}>  $b  puntos [lat, lng]
     */
    public static function perimetrosSeSuperponen(array $a, array $b): bool
    {
        if (count($a) < 3 || count($b) < 3) {
            return false;
        }

        $todos = array_merge($a, $b);
        $latitudBase = array_sum(array_column($todos, 0)) / count($todos);
        $longitudBase = array_sum(array_column($todos, 1)) / count($todos);
        $metrosPorGradoLng = 111_320 * cos(deg2rad($latitudBase));

        $aPlano = array_map(fn (array $p) => [((float) $p[1] - $longitudBase) * $metrosPorGradoLng, ((float) $p[0] - $latitudBase) * 111_320], $a);
        $bPlano = array_map(fn (array $p) => [((float) $p[1] - $longitudBase) * $metrosPorGradoLng, ((float) $p[0] - $latitudBase) * 111_320], $b);

        foreach (self::aristas($aPlano) as [$inicioA, $finA]) {
            foreach (self::aristas($bPlano) as [$inicioB, $finB]) {
                if (self::aristasSeCruzan($inicioA, $finA, $inicioB, $finB)) {
                    return true;
                }
            }
        }

        foreach ([[$aPlano, $bPlano], [$bPlano, $aPlano]] as [$desde, $hacia]) {
            foreach (self::puntosDeMuestra($desde) as $punto) {
                if (self::estaDentro($punto, $hacia)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Si la ubicación (lat, lng) cae dentro del perímetro de la zona, contando el borde como parte de ella.
     * Sirve para que la app del ciudadano encuentre su zona a partir de su GPS.
     *
     * @param  array<int, array{0: float|int|string, 1: float|int|string}>  $perimetro  puntos [lat, lng]
     */
    public static function perimetroContiene(array $perimetro, float $latitud, float $longitud): bool
    {
        if (count($perimetro) < 3) {
            return false;
        }

        $metrosPorGradoLng = 111_320 * cos(deg2rad($latitud));
        $plano = array_map(fn (array $p) => [((float) $p[1] - $longitud) * $metrosPorGradoLng, ((float) $p[0] - $latitud) * 111_320], $perimetro);
        $punto = [0.0, 0.0];

        foreach (self::aristas($plano) as [$inicio, $fin]) {
            if (self::distanciaASegmento($punto, $inicio, $fin) <= self::TOLERANCIA_METROS) {
                return true;
            }
        }

        return self::estaDentro($punto, $plano);
    }

    /**
     * @param  array<int, array{0: float, 1: float}>  $poligono
     * @return array<int, array{0: array{0: float, 1: float}, 1: array{0: float, 1: float}}>
     */
    private static function aristas(array $poligono): array
    {
        $total = count($poligono);

        return array_map(fn (int $i) => [$poligono[$i], $poligono[($i + 1) % $total]], array_keys($poligono));
    }

    /**
     * Vértices, mitad de cada arista y centro del polígono.
     *
     * @param  array<int, array{0: float, 1: float}>  $poligono
     * @return array<int, array{0: float, 1: float}>
     */
    private static function puntosDeMuestra(array $poligono): array
    {
        $puntos = $poligono;

        foreach (self::aristas($poligono) as [$inicio, $fin]) {
            $puntos[] = [($inicio[0] + $fin[0]) / 2, ($inicio[1] + $fin[1]) / 2];
        }

        $puntos[] = [array_sum(array_column($poligono, 0)) / count($poligono), array_sum(array_column($poligono, 1)) / count($poligono)];

        return $puntos;
    }

    /**
     * Dos segmentos se cruzan de verdad cuando cada uno separa los extremos del otro, con un margen que
     * deja fuera los bordes compartidos o que apenas se tocan.
     *
     * @param  array{0: float, 1: float}  $a1
     * @param  array{0: float, 1: float}  $a2
     * @param  array{0: float, 1: float}  $b1
     * @param  array{0: float, 1: float}  $b2
     */
    private static function aristasSeCruzan(array $a1, array $a2, array $b1, array $b2): bool
    {
        $margen = self::TOLERANCIA_METROS;
        $d1 = self::distanciaConSigno($a1, $a2, $b1);
        $d2 = self::distanciaConSigno($a1, $a2, $b2);
        $d3 = self::distanciaConSigno($b1, $b2, $a1);
        $d4 = self::distanciaConSigno($b1, $b2, $a2);

        $separaB = ($d1 > $margen && $d2 < -$margen) || ($d1 < -$margen && $d2 > $margen);
        $separaA = ($d3 > $margen && $d4 < -$margen) || ($d3 < -$margen && $d4 > $margen);

        return $separaB && $separaA;
    }

    /**
     * Distancia en metros del punto a la recta que pasa por $inicio y $fin; el signo dice de qué lado queda.
     *
     * @param  array{0: float, 1: float}  $inicio
     * @param  array{0: float, 1: float}  $fin
     * @param  array{0: float, 1: float}  $punto
     */
    private static function distanciaConSigno(array $inicio, array $fin, array $punto): float
    {
        $largo = hypot($fin[0] - $inicio[0], $fin[1] - $inicio[1]);

        if ($largo == 0.0) {
            return 0.0;
        }

        return (($fin[0] - $inicio[0]) * ($punto[1] - $inicio[1]) - ($fin[1] - $inicio[1]) * ($punto[0] - $inicio[0])) / $largo;
    }

    /**
     * Si el punto cae estrictamente dentro del polígono (los puntos sobre el borde, con el margen, no cuentan).
     *
     * @param  array{0: float, 1: float}  $punto
     * @param  array<int, array{0: float, 1: float}>  $poligono
     */
    private static function estaDentro(array $punto, array $poligono): bool
    {
        foreach (self::aristas($poligono) as [$inicio, $fin]) {
            if (self::distanciaASegmento($punto, $inicio, $fin) <= self::TOLERANCIA_METROS) {
                return false;
            }
        }

        $dentro = false;
        $total = count($poligono);

        for ($i = 0, $j = $total - 1; $i < $total; $j = $i++) {
            [$xi, $yi] = $poligono[$i];
            [$xj, $yj] = $poligono[$j];

            if (($yi > $punto[1]) !== ($yj > $punto[1]) && $punto[0] < ($xj - $xi) * ($punto[1] - $yi) / ($yj - $yi) + $xi) {
                $dentro = ! $dentro;
            }
        }

        return $dentro;
    }

    /**
     * @param  array{0: float, 1: float}  $punto
     * @param  array{0: float, 1: float}  $inicio
     * @param  array{0: float, 1: float}  $fin
     */
    private static function distanciaASegmento(array $punto, array $inicio, array $fin): float
    {
        $dx = $fin[0] - $inicio[0];
        $dy = $fin[1] - $inicio[1];
        $largoCuadrado = $dx * $dx + $dy * $dy;

        $avance = $largoCuadrado == 0.0
            ? 0.0
            : max(0.0, min(1.0, (($punto[0] - $inicio[0]) * $dx + ($punto[1] - $inicio[1]) * $dy) / $largoCuadrado));

        return hypot($punto[0] - ($inicio[0] + $avance * $dx), $punto[1] - ($inicio[1] + $avance * $dy));
    }
}
