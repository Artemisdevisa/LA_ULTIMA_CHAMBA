<?php

namespace App\Models;

use Database\Factories\ContratoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Contrato extends Model
{
    /** @use HasFactory<ContratoFactory> */
    use HasFactory;

    protected $table = 'contratos';

    protected $fillable = [
        'personal_id',
        'tipo',
        'fecha_inicio',
        'fecha_termino',
        'salario',
        'periodo_prueba_meses',
        'activo',
    ];

    public const TIPO_NOMBRADO = 'nombrado';

    public const TIPO_PERMANENTE = 'permanente';

    public const TIPO_EVENTUAL = 'eventual';

    public const ETIQUETAS_TIPO = [
        self::TIPO_NOMBRADO => 'Nombrado',
        self::TIPO_PERMANENTE => 'Permanente',
        self::TIPO_EVENTUAL => 'Temporal',
    ];

    public const TIPOS = [
        self::TIPO_NOMBRADO,
        self::TIPO_PERMANENTE,
        self::TIPO_EVENTUAL,
    ];

    public const MESES_MAXIMOS_EVENTUAL = 3;

    public const MESES_DE_ESPERA_TRAS_EVENTUAL = 2;

    public const TIPOS_CON_VACACIONES = [
        self::TIPO_NOMBRADO,
        self::TIPO_PERMANENTE,
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date:Y-m-d',
            'fecha_termino' => 'date:Y-m-d',
            'salario' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }

    public static function etiquetaTipo(string $tipo): string
    {
        return self::ETIQUETAS_TIPO[$tipo] ?? ucfirst($tipo);
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class)->withTrashed();
    }

    public function scopeSeSolapaCon(Builder $consulta, string $inicio, ?string $termino): Builder
    {
        return $consulta
            ->when($termino !== null, fn (Builder $contratos) => $contratos->where('fecha_inicio', '<=', $termino))
            ->where(fn (Builder $contratos) => $contratos->whereNull('fecha_termino')->orWhere('fecha_termino', '>=', $inicio));
    }

    public function scopeEventualTerminadoAntesDe(Builder $consulta, string $inicio): Builder
    {
        return $consulta->where('tipo', self::TIPO_EVENTUAL)
            ->whereNotNull('fecha_termino')
            ->where('fecha_termino', '<', $inicio)
            ->where('fecha_termino', '>', Carbon::parse($inicio)->subMonths(self::MESES_DE_ESPERA_TRAS_EVENTUAL)->toDateString());
    }
}
