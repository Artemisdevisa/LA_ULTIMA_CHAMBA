<?php

namespace Database\Factories;

use App\Models\Feriado;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Feriado>
 */
class FeriadoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fecha' => fake()->unique()->dateTimeBetween('2027-01-01', '2035-12-31')->format('Y-m-d'),
            'descripcion' => fake()->sentence(3),
            'activo' => true,
        ];
    }

    /**
     * Feriado desactivado: no cuenta en las validaciones.
     */
    public function inactivo(): static
    {
        return $this->state(['activo' => false]);
    }
}
