<?php

namespace Database\Factories;

use App\Models\CoordenadasZona;
use App\Models\Zona;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CoordenadasZona>
 */
class CoordenadasZonaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'zona_id' => Zona::factory(),
            'latitud' => fake()->latitude(-6.80, -6.70),
            'longitud' => fake()->longitude(-79.90, -79.80),
            'orden_punto' => 1,
        ];
    }
}
