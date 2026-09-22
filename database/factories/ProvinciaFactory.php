<?php

namespace Database\Factories;

use App\Models\Departamento;
use App\Models\Provincia;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Provincia>
 */
class ProvinciaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'departamento_id' => Departamento::factory(),
            'nombre' => fake()->unique()->city(),
            'codigo' => strtoupper(fake()->unique()->bothify('???##')),
        ];
    }
}
