<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class Programacion extends Model
{
    use HasFactory;

    protected $table = 'programaciones';

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_INICIADO = 'iniciado';

    public const ESTADO_FINALIZADA = 'finalizada';

    public const DIAS_SEMANA = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    public ?int $temporalAyudanteId = null;

    protected $fillable = [
        'estado',
        'grupo_personal_id',
        'zona_id',
        'vehiculo_id',
        'conductor_id',
        'ayudante_id',
        'turno_id',
        'dias_semana',
        'fecha_inicio',
        'fecha_termino',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dias_semana' => 'array',
            'fecha_inicio' => 'date:Y-m-d',
            'fecha_termino' => 'date:Y-m-d',
            'creado_en' => 'datetime',
            'actualizado_en' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Programacion $programacion) {
            if ($programacion->temporalAyudanteId !== null) {
                $programacion->ayudantes()->syncWithoutDetaching([$programacion->temporalAyudanteId]);
                $programacion->unsetRelation('ayudantes');
            }
        });
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(Turno::class, 'turno_id');
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class, 'vehiculo_id');
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'conductor_id', 'id')->withTrashed();
    }

    public function ayudantes(): BelongsToMany
    {
        return $this->belongsToMany(Personal::class, 'ayudante_programacion', 'programacion_id', 'personal_id');
    }

    public function getAyudanteAttribute(): ?Personal
    {
        return $this->relationLoaded('ayudantes')
            ? $this->ayudantes->first()
            : $this->ayudantes()->first();
    }

    public function getAyudanteIdAttribute(): ?int
    {
        return $this->getAyudanteAttribute()?->id;
    }

    public function setAyudanteIdAttribute($value): void
    {
        $this->temporalAyudanteId = $value ? (int) $value : null;
    }

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(GrupoPersonal::class, 'grupo_personal_id');
    }

    /**
     * Las fechas de un rango que caen en alguno de los días de la semana indicados.
     *
     * @param  array<int, string>  $dias  Nombres como en DIAS_SEMANA ('Lunes', 'Miércoles'...)
     * @return array<int, string> fechas en formato Y-m-d
     */
    public static function fechasDeRecoleccion(string $inicio, string $fin, array $dias): array
    {
        $numerosDeDia = array_map(fn (string $dia) => array_search($dia, self::DIAS_SEMANA, true) + 1, array_intersect($dias, self::DIAS_SEMANA));
        $fechas = [];

        for ($fecha = CarbonImmutable::parse($inicio); $fecha->lte(CarbonImmutable::parse($fin)); $fecha = $fecha->addDay()) {
            if (in_array($fecha->dayOfWeekIso, $numerosDeDia, true)) {
                $fechas[] = $fecha->toDateString();
            }
        }

        return $fechas;
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class, 'zona_id');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(HistorialProgramacion::class, 'programacion_id')->latest('id');
    }

    /**
     * Los datos de la programación como texto legible, para comparar antes y después de un cambio.
     *
     * @return array<string, string>
     */
    public function resumenParaHistorial(): array
    {
        $this->unsetRelations()->load(['zona', 'turno', 'vehiculo', 'conductor', 'ayudantes', 'grupo']);

        return [
            'Grupo' => $this->grupo?->nombre ?? 'Sin grupo',
            'Zona' => $this->zona?->nombre ?? '—',
            'Turno' => $this->turno?->nombre ?? '—',
            'Vehículo' => $this->vehiculo?->placa ?? '—',
            'Conductor' => $this->conductor?->nombre_completo ?? '—',
            'Ayudantes' => $this->ayudantes->map->nombre_completo->sort()->implode(', ') ?: '—',
            'Días' => implode(', ', (array) $this->dias_semana) ?: '—',
            'Inicio' => $this->fecha_inicio->format('d/m/Y'),
            'Término' => $this->fecha_termino->format('d/m/Y'),
        ];
    }

    /**
     * Qué campos cambiaron entre dos resúmenes.
     *
     * @param  array<string, string>  $antes
     * @param  array<string, string>  $despues
     * @return array<string, array{antes: ?string, despues: string}>
     */
    public static function diferencias(array $antes, array $despues): array
    {
        $cambios = [];

        foreach ($despues as $campo => $valor) {
            if (($antes[$campo] ?? null) !== $valor) {
                $cambios[$campo] = ['antes' => $antes[$campo] ?? null, 'despues' => $valor];
            }
        }

        return $cambios;
    }

    /**
     * Deja constancia de lo ocurrido con esta programación, con el usuario que lo hizo.
     *
     * @param  array<string, array{antes: ?string, despues: string}>  $cambios
     */
    public function registrarHistorial(string $accion, ?string $detalle = null, array $cambios = []): void
    {
        $usuario = Auth::user();

        $this->historial()->create([
            'usuario_nombre' => $usuario ? ($usuario->nombre_completo ?? $usuario->name ?? null) : null,
            'accion' => $accion,
            'detalle' => $detalle,
            'cambios' => $cambios ?: null,
        ]);
    }

    public function recorridos(): HasMany
    {
        return $this->hasMany(Recorrido::class, 'programacion_id');
    }
}
