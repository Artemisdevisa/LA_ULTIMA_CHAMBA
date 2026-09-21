<?php

namespace App\Models;

use Database\Factories\PersonalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Personal extends Model
{
    /** @use HasFactory<PersonalFactory> */
    use HasFactory;

    /**
     * Licencias que se aceptan para los conductores: solo las que sirven para los vehículos de la
     * municipalidad. Clase A para camiones y clase B para moto carguera, con lo que permite cada categoría.
     *
     * @var array<string, array<string, string>>
     */
    public const CLASES_DE_LICENCIA = [
        'A' => [
            'IIIb' => 'Los de la A-I, A-IIa y A-IIb: camiones pesados, chasis cabinado, remolques, grúas y volquetes.',
            'IIIc' => 'Máxima categoría: todos los vehículos de las categorías anteriores, incluidos los camiones.',
        ],
        'B' => [
            'IIc' => 'Los de la B-IIa y B-IIb, más mototaxis y trimotos (3 ruedas), incluidas las de carga (moto carguera).',
        ],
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
        'direccion',
        'fecha_nacimiento',
        'imagen',
        'funcion_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date:Y-m-d',
        ];
    }

    /**
     * Nombre para mostrar: "Apellido paterno Apellido materno, Nombres".
     */
    protected function nombreCompleto(): Attribute
    {
        return Attribute::get(function () {
            $apellidos = trim("{$this->apellido_paterno} {$this->apellido_materno}");

            return $apellidos === '' ? $this->nombres : "{$apellidos}, {$this->nombres}";
        });
    }

    public function funcion(): BelongsTo
    {
        return $this->belongsTo(Funcion::class);
    }

    public function contratos(): HasMany
    {
        return $this->hasMany(Contrato::class);
    }

    public function vacaciones(): HasMany
    {
        return $this->hasMany(Vacacion::class);
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(Asistencia::class);
    }

    /**
     * Orden alfabético por apellidos y luego por nombres.
     */
    public function scopeOrdenado(Builder $query): Builder
    {
        return $query->orderBy('apellido_paterno')->orderBy('apellido_materno')->orderBy('nombres');
    }

    /**
     * Busca por nombres, apellidos o DNI. Cada palabra escrita debe coincidir con alguno de ellos.
     */
    public function scopeBuscar(Builder $query, string $texto): Builder
    {
        foreach (preg_split('/\s+/', trim($texto), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $query->where(function (Builder $filtro) use ($palabra) {
                $filtro->where('nombres', 'like', "%{$palabra}%")
                    ->orWhere('apellido_paterno', 'like', "%{$palabra}%")
                    ->orWhere('apellido_materno', 'like', "%{$palabra}%")
                    ->orWhere('dni', 'like', "%{$palabra}%");
            });
        }

        return $query;
    }

    /**
     * Solo el personal nombrado o con contrato permanente tiene vacaciones.
     */
    public function scopeConDerechoAVacaciones(Builder $query): Builder
    {
        return $query->whereHas('contratos', function (Builder $contratos) {
            $contratos->whereIn('tipo', Contrato::TIPOS_CON_VACACIONES);
        });
    }

    /**
     * Todas las categorías de licencia, sin repetir.
     *
     * @return list<string>
     */
    public static function categoriasDeLicencia(): array
    {
        return array_values(array_unique(array_merge(...array_map('array_keys', array_values(self::CLASES_DE_LICENCIA)))));
    }

    public function urlImagen(): ?string
    {
        return $this->imagen ? Storage::disk('public')->url($this->imagen) : null;
    }
}
