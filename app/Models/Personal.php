<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\PersonalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * El personal (trabajadores) inicia sesión con su propia cuenta: esta es la tabla de
 * autenticación del panel. Los ciudadanos tienen su cuenta aparte, en el modelo User.
 */
class Personal extends Authenticatable
{
    /** @use HasFactory<PersonalFactory> */
    use HasApiTokens, HasFactory, SoftDeletes;

    public const CLASES_DE_LICENCIA = ['A', 'B'];

    public const CATEGORIAS_DE_LICENCIA = [
        'I' => ['A', 'B'],
        'IIa' => ['A', 'B'],
        'IIb' => ['A', 'B'],
        'IIc' => ['B'],
        'IIIa' => ['A'],
        'IIIb' => ['A'],
        'IIIc' => ['A'],
    ];

    public const DESCRIPCIONES_DE_LICENCIA = [
        'A-I' => 'Autos, camionetas y vehículos de carga ligera particulares (hasta 3.5 toneladas). Es la licencia base que se obtiene por primera vez.',
        'A-IIa' => 'Taxis, transporte escolar, turístico, ambulancias y vehículos de emergencia.',
        'A-IIb' => 'Microbuses y minibuses, o carga de hasta 12 toneladas.',
        'A-IIIa' => 'Ómnibus urbanos e interurbanos de gran capacidad para transporte de pasajeros.',
        'A-IIIb' => 'Vehículos de carga pesada mayores a 12 toneladas (remolques, volquetes, grúas).',
        'A-IIIc' => 'La más completa: incluye todos los vehículos de las categorías anteriores y el transporte de materiales peligrosos.',
        'B-I' => 'Vehículos no motorizados de 3 ruedas (triciclos) para transporte público especial de pasajeros.',
        'B-IIa' => 'Bicimotos para transportar pasajeros o mercancías.',
        'B-IIb' => 'Bicimotos y motocicletas de 2 ruedas o con sidecar.',
        'B-IIc' => 'Mototaxis y trimotos motorizados dedicados al transporte de pasajeros o mercancías.',
    ];

    protected $table = 'personal';

    protected $fillable = [
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'dni',
        'licencia',
        'licencia_clase',
        'licencia_categoria',
        'email',
        'telefono',
        'direccion',
        'fecha_nacimiento',
        'imagen',
        'funcion_id',
        'activo',
        'password',
    ];

    /** @var list<string> */
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date:Y-m-d',
            'activo' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /**
     * Todos tienen contraseña (para marcar asistencia), pero solo inician sesión en el panel
     * las funciones activas que requieren cuenta y tienen acceso al panel (independiente de la app).
     */
    public function puedeEntrarAlPanelWeb(): bool
    {
        return $this->funcion->activo && $this->funcion->requiere_cuenta && $this->funcion->acceso_panel;
    }

    /**
     * El acceso a cada módulo y acción del panel lo decide la Función de la persona, no la persona misma.
     */
    public function tienePermiso(string $modulo, string $accion): bool
    {
        return $this->funcion?->tienePermiso($modulo, $accion) ?? false;
    }

    public function funcion(): BelongsTo
    {
        return $this->belongsTo(Funcion::class);
    }

    public function contratos(): HasMany
    {
        return $this->hasMany(Contrato::class);
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(Asistencia::class);
    }

    public function vacaciones(): HasMany
    {
        return $this->hasMany(Vacacion::class);
    }

    public function scopeOrdenado(Builder $consulta): Builder
    {
        return $consulta->orderBy('apellido_paterno')->orderBy('apellido_materno')->orderBy('nombres');
    }

    public function scopeBuscar(Builder $consulta, string $texto): Builder
    {
        foreach (explode(' ', trim($texto)) as $palabra) {
            if ($palabra === '') {
                continue;
            }
            $consulta->where(function (Builder $filtro) use ($palabra) {
                $filtro->where('nombres', 'like', "%{$palabra}%")
                    ->orWhere('apellido_paterno', 'like', "%{$palabra}%")
                    ->orWhere('apellido_materno', 'like', "%{$palabra}%")
                    ->orWhere('dni', 'like', "%{$palabra}%");
            });
        }

        return $consulta;
    }

    public function scopeConDerechoAVacaciones(Builder $consulta): Builder
    {
        return $consulta->whereHas('contratos', function (Builder $contratos) {
            $contratos->where('activo', true)->whereIn('tipo', Contrato::TIPOS_CON_VACACIONES);
        });
    }

    public function scopeConContratoVigente(Builder $consulta, string $desde, ?string $hasta = null, array $tipos = []): Builder
    {
        $hasta ??= $desde;

        return $consulta->whereHas('contratos', function (Builder $contratos) use ($desde, $hasta, $tipos) {
            $contratos->where('activo', true)->where('fecha_inicio', '<=', $desde)
                ->where(function (Builder $termino) use ($hasta) {
                    $termino->whereNull('fecha_termino')->orWhere('fecha_termino', '>=', $hasta);
                })
                ->when($tipos !== [], fn (Builder $consulta) => $consulta->whereIn('tipo', $tipos));
        });
    }

    public function scopeSinVacacionesEn(Builder $consulta, string $desde, ?string $hasta = null): Builder
    {
        $hasta ??= $desde;

        return $consulta->whereDoesntHave('vacaciones', function (Builder $vacaciones) use ($desde, $hasta) {
            $vacaciones->aprobadas()->where('fecha_inicio', '<=', $hasta)->where('fecha_fin', '>=', $desde);
        });
    }

    /**
     * Motivo por el que no puede trabajar en esas fechas (sin contrato o de vacaciones), o null.
     *
     * @param  list<string>  $fechas  fechas Y-m-d
     */
    public function motivoNoDisponibleEn(array $fechas): ?string
    {
        $formatear = fn (array $lista): string => implode(', ', array_map(fn (string $fecha) => Carbon::parse($fecha)->format('d/m/Y'), $lista));

        # la lista de fechas sin contrato
        $sinContrato = array_values(array_filter($fechas, fn (string $fecha) => ! self::whereKey($this->id)->conContratoVigente($fecha)->exists()));

        if ($sinContrato !== []) {
            return "{$this->nombre_legible} no tiene contrato vigente el {$formatear($sinContrato)}.";
        }

        $deVacaciones = array_values(array_filter($fechas, fn (string $fecha) => ! self::whereKey($this->id)->sinVacacionesEn($fecha)->exists()));

        if ($deVacaciones !== []) {
            return "{$this->nombre_legible} está de vacaciones el {$formatear($deVacaciones)}.";
        }

        return null;
    }

    /**
     * Nombre en orden natural y sin coma ("Rosa Elena Flores Ramírez"), para listas donde la coma de
     * "Apellidos, Nombres" confunde porque parece separar a varias personas.
     */
    public function getNombreLegibleAttribute(): string
    {
        return implode(' ', array_filter([$this->nombres, $this->apellido_paterno, $this->apellido_materno]));
    }

    public function getNombreCompletoAttribute(): string
    {
        $apellidos = trim($this->apellido_paterno.' '.$this->apellido_materno);

        if ($apellidos === '') {
            return $this->nombres;
        }

        return $apellidos.', '.$this->nombres;
    }

    public function urlImagen(): ?string
    {
        if ($this->imagen === null) {
            return null;
        }

        return asset('storage/'.$this->imagen);
    }

    public function resumenParaDetalle(): array
    {
        $contratos = [];
        foreach ($this->contratos->sortByDesc('fecha_inicio') as $contrato) {
            $contratos[] = [
                'tipo' => ucfirst($contrato->tipo),
                'inicio' => $contrato->fecha_inicio->format('d/m/Y'),
                'termino' => $contrato->fecha_termino?->format('d/m/Y') ?? '—',
            ];
        }

        $vacaciones = [];
        foreach ($this->vacaciones->sortByDesc('anio') as $vacacion) {
            $vacaciones[] = [
                'anio' => $vacacion->anio,
                'programados' => $vacacion->dias_programados,
                'pendientes' => $vacacion->dias_pendientes,
            ];
        }

        $licencia = '—';
        if ($this->licencia) {
            $licencia = $this->licencia.' — Clase '.$this->licencia_clase.', categoría '.$this->licencia_categoria;
        }

        return [
            'foto' => $this->urlImagen(),
            'nombre' => $this->nombre_completo,
            'dni' => $this->dni,
            'licencia' => $licencia,
            'correo' => $this->email,
            'direccion' => $this->direccion ?? '—',
            'nacimiento' => $this->fecha_nacimiento->format('d/m/Y'),
            'funcion' => $this->funcion->nombre,
            'contratos' => $contratos,
            'vacaciones' => $vacaciones,
        ];
    }
}
