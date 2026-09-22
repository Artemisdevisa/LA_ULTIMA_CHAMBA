<?php

namespace Database\Factories;

use App\Models\Contrato;
use App\Models\Personal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contrato>
 */
class ContratoFactory extends Factory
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
            'tipo' => Contrato::TIPO_PERMANENTE,
            'fecha_inicio' => now()->toDateString(),
            'fecha_termino' => null,
        ];
    }
}
