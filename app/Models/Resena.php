<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Resena extends Model
{
    use HasFactory;

    /** Hasta cuántas estrellas una reseña cuenta como "calificación baja" (requiere atención). */
    public const CALIFICACION_BAJA_MAXIMA = 2;

    protected $table = 'resenas';

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'usuario_id',
        'zona_id',
        'recorrido_id',
        'calificacion',
        'comentario',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'calificacion' => 'integer',
            'creado_en' => 'datetime',
            'actualizado_en' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class);
    }

    public function recorrido(): BelongsTo
    {
        return $this->belongsTo(Recorrido::class);
    }

    /**
     * Reseñas en las que el ciudadano escribió un comentario (no vacío).
     */
    public function scopeConComentario(Builder $consulta): Builder
    {
        return $consulta->whereNotNull('comentario')->where('comentario', '!=', '');
    }

    /**
     * Reseñas con calificación baja (de 1 a CALIFICACION_BAJA_MAXIMA estrellas).
     */
    public function scopeCalificacionBaja(Builder $consulta): Builder
    {
        return $consulta->where('calificacion', '<=', self::CALIFICACION_BAJA_MAXIMA);
    }

    /**
     * Busca el texto en el comentario, el nombre del ciudadano o el nombre de la zona.
     */
    public function scopeBuscar(Builder $consulta, string $texto): Builder
    {
        $patron = '%'.trim($texto).'%';

        return $consulta->where(fn (Builder $grupo) => $grupo
            ->where('comentario', 'like', $patron)
            ->orWhereHas('usuario', fn (Builder $usuario) => $usuario->where('name', 'like', $patron))
            ->orWhereHas('zona', fn (Builder $zona) => $zona->where('nombre', 'like', $patron)));
    }

    /**
     * Promedio de estrellas de todas las reseñas, con un decimal (0 si aún no hay reseñas).
     */
    public static function calificacionPromedio(): float
    {
        return round((float) self::query()->avg('calificacion'), 1);
    }

    /**
     * Tarjetas de resumen del módulo Reseñas, calculadas sobre todas las reseñas (no dependen de los filtros).
     *
     * @return array{promedio: float, total: int, con_comentario: int, porcentaje_con_comentario: int, bajas: int}
     */
    public static function resumen(): array
    {
        $total = self::query()->count();
        $conComentario = self::query()->conComentario()->count();

        return [
            'promedio' => self::calificacionPromedio(),
            'total' => $total,
            'con_comentario' => $conComentario,
            'porcentaje_con_comentario' => $total > 0 ? (int) round($conComentario * 100 / $total) : 0,
            'bajas' => self::query()->calificacionBaja()->count(),
        ];
    }
}
