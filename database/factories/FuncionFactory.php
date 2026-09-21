<?php

namespace Database\Factories;

use App\Models\Funcion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Funcion>
 */
class FuncionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->jobTitle(),
            'descripcion' => fake()->sentence(),
            'es_predefinida' => false,
        ];
    }

    public function predefinida(): static
    {
        return $this->state(['es_predefinida' => true]);
    }
}
