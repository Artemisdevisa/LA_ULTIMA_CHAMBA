<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MantenimientoDia extends Model
{
    use HasFactory;

    protected $table = 'mantenimiento_dias';

    public const PENDIENTE = 'pendiente';

    public const REALIZADO = 'realizado';

    public const NO_REALIZADO = 'no_realizado';

    public const ESTADOS = [
        self::PENDIENTE => 'Pendiente',
        self::REALIZADO => 'Realizado',
        self::NO_REALIZADO => 'No realizado',
    ];

    protected $fillable = [
        'horario_id',
        'fecha',
        'observacion',
        'imagen',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date:Y-m-d',
        ];
    }

    public function horario(): BelongsTo
    {
        return $this->belongsTo(MantenimientoHorario::class, 'horario_id');
    }

    public function urlImagen(): ?string
    {
        return $this->imagen ? asset('storage/'.$this->imagen) : null;
    }

    public function eliminarConImagen(): void
    {
        if ($this->imagen) {
            Storage::disk('public')->delete($this->imagen);
        }

        $this->delete();
    }
}
