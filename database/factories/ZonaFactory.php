<?php

namespace Database\Factories;

use App\Models\Distrito;
use App\Models\Zona;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Zona>
 */
class ZonaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'distrito_id' => Distrito::factory(),
            'nombre' => fake()->unique()->streetName(),
            'descripcion' => fake()->optional()->sentence(),
            'estado' => true,
            'area' => fake()->randomFloat(2, 0.1, 10),
        ];
    }
}
