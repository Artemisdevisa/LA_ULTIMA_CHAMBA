<?php

namespace Database\Factories;

use App\Models\Distrito;
use App\Models\Provincia;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Distrito>
 */
class DistritoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $provincia = Provincia::factory()->create();

        return [
            'departamento_id' => $provincia->departamento_id,
            'provincia_id' => $provincia->id,
            'nombre' => fake()->unique()->city(),
            'codigo' => strtoupper(fake()->unique()->bothify('???###')),
        ];
    }
}
