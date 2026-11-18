<?php

namespace Database\Factories;

use App\Models\Mantenimiento;
use App\Models\Personal;
use App\Models\Vehiculo;
use Illuminate\Database\Eloquent\Factories\Factory;

class MantenimientoHorarioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'mantenimiento_id' => Mantenimiento::factory(),
            'vehiculo_id' => Vehiculo::factory(),
            'responsable_id' => Personal::factory(),
            'tipo' => 'preventivo',
            'dia_semana' => 'Lunes',
            'hora_inicio' => '08:00',
            'hora_fin' => '11:00',
        ];
    }
}
