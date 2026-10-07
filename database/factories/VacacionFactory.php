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
            'estado' => Vacacion::ESTADO_APROBADO,
            'fecha_solicitud' => now()->toDateString(),
            'anio' => (int) now()->year,
            'dias_programados' => 15,
            'dias_pendientes' => 15,
        ];
    }

    public function pendiente(): static
    {
        return $this->state(['estado' => Vacacion::ESTADO_PENDIENTE]);
    }

    public function rechazada(): static
    {
        return $this->state(['estado' => Vacacion::ESTADO_RECHAZADO]);
    }
}
