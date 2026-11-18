<?php

namespace Database\Factories;

use App\Models\MantenimientoDia;
use App\Models\MantenimientoHorario;
use Illuminate\Database\Eloquent\Factories\Factory;

class MantenimientoDiaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'horario_id' => MantenimientoHorario::factory(),
            'fecha' => '2026-12-01',
            'estado' => MantenimientoDia::PENDIENTE,
        ];
    }
}
