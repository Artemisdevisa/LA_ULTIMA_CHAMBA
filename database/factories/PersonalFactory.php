<?php

namespace Database\Factories;

use App\Models\Funcion;
use App\Models\Permiso;
use App\Models\Personal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Personal>
 */
class PersonalFactory extends Factory
{
    /**
     * Para los tests: una persona que entra al panel y puede hacer de todo ahí, como si fuera
     * administrador. Una función recién creada no tiene permisos (y por eso no entra a nada),
     * así que aquí se le dan todos a propósito.
     */
    public function conAccesoPanelWeb(): static
    {
        return $this->state(['activo' => true])
            ->for(
                Funcion::factory()
                    ->state(['requiere_cuenta' => true, 'acceso_app' => false, 'acceso_panel' => true])
                    ->afterCreating(function (Funcion $funcion) {
                        Permiso::asegurarCatalogo();
                        $funcion->permisos()->sync(Permiso::all());
                    }),
                'funcion'
            );
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {

        return [
            'nombres' => fake()->firstName(),
            'apellido_paterno' => fake()->lastName(),
            'apellido_materno' => fake()->lastName(),
            'dni' => fake()->unique()->numerify('########'),
            'licencia' => null,
            'licencia_clase' => null,
            'licencia_categoria' => null,
            'email' => fake()->unique()->safeEmail(),
            'direccion' => fake()->address(),
            'fecha_nacimiento' => fake()->dateTimeBetween('-60 years', '-20 years')->format('Y-m-d'),
            'imagen' => null,
            'funcion_id' => Funcion::factory(),
        ];

    }
}
