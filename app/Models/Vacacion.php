<?php

namespace App\Models;

use Database\Factories\VacacionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vacacion extends Model
{
    /** @use HasFactory<VacacionFactory> */
    use HasFactory;

    public const MAXIMO_DIAS_POR_ANIO = 30;

    protected $table = 'vacaciones';

    protected $fillable = ['personal_id', 'anio', 'dias_programados', 'dias_pendientes'];

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class);
    }
}
