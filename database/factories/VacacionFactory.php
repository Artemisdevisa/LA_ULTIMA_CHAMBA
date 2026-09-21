<?php

namespace Database\Factories;

use App\Models\Personal;
use App\Models\Vacacion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vacacion>
 */
class VacacionFactory extends Factory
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
            'anio' => (int) now()->year,
            'dias_programados' => 15,
            'dias_pendientes' => 15,
        ];
    }
}
