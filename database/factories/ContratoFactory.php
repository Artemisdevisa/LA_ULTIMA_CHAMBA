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
            'salario' => fake()->randomFloat(2, 1025, 3000),
        ];
    }

    public function nombrado(): static
    {
        return $this->state(['tipo' => Contrato::TIPO_NOMBRADO]);
    }

    public function eventual(): static
    {
        return $this->state([
            'tipo' => Contrato::TIPO_EVENTUAL,
            'fecha_termino' => now()->startOfYear()->addMonths(2)->toDateString(),
        ]);
    }
}
