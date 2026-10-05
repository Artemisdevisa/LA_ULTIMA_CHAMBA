<?php

namespace Database\Factories;

use App\Models\Asistencia;
use App\Models\Personal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asistencia>
 */
class AsistenciaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'personal_id' => Personal::factory(),
            'fecha' => now()->toDateString(),
            'hora_marcado' => '07:00:00',
            'tipo' => 'entrada',
            'estado' => 'presente',
        ];
    }
}
