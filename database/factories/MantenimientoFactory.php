<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class MantenimientoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nombre' => 'MANT. DICIEMBRE 2026',
            'fecha_inicio' => '2026-12-01',
            'fecha_fin' => '2026-12-31',
        ];
    }
}
