<?php

namespace App\Models;

use Database\Factories\ContratoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
    ];

    public const TIPO_NOMBRADO = 'nombrado';

    public const TIPO_PERMANENTE = 'permanente';

    public const TIPO_EVENTUAL = 'eventual';

    public const TIPOS = [
        self::TIPO_NOMBRADO,
        self::TIPO_PERMANENTE,
        self::TIPO_EVENTUAL,
    ];

    public const MESES_MAXIMOS_EVENTUAL = 2;

    public const TIPOS_CON_VACACIONES = [
        self::TIPO_NOMBRADO,
        self::TIPO_PERMANENTE,
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date:Y-m-d',
            'fecha_termino' => 'date:Y-m-d',
        ];
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class)->withTrashed();
    }
}
