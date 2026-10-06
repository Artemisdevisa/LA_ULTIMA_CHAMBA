<?php

namespace Database\Factories;

use App\Models\ColorVehiculo;
use App\Models\Modelo;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use Database\Seeders\CatalogoVehiculoSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehiculo>
 */
class VehiculoFactory extends Factory
{
    protected $model = Vehiculo::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $this->asegurarCatalogos();

        return [
            'nombre' => 'Unidad '.fake()->unique()->numberBetween(1, 9999),
            'codigo' => strtoupper(fake()->unique()->bothify('VEH-####')),
            'placa' => strtoupper(fake()->unique()->bothify('???###')),
            'anio' => fake()->numberBetween(2015, (int) date('Y')),
            'capacidad_ocupantes' => fake()->numberBetween(2, 4),
            'capacidad_carga' => fake()->numberBetween(3000, 15000),
            'capacidad_combustible' => fake()->numberBetween(50, 300),
            'capacidad_compactacion' => fake()->numberBetween(5, 20),
            'descripcion' => fake()->sentence(),
            'estado' => fake()->boolean(80),
            'modelo_id' => Modelo::inRandomOrder()->value('id'),
            'color_id' => ColorVehiculo::inRandomOrder()->value('id'),
            'tipo_vehiculo_id' => TipoVehiculo::inRandomOrder()->value('id'),
        ];
    }

    /**
     * Vehículo fuera de servicio.
     */
    public function inactivo(): static
    {
        return $this->state(['estado' => false]);
    }

    /**
     * Los vehículos dependen de marcas, modelos, tipos y colores: si faltan, se siembran.
     */
    private function asegurarCatalogos(): void
    {
        if (Modelo::doesntExist() || ColorVehiculo::doesntExist() || TipoVehiculo::doesntExist()) {
            (new CatalogoVehiculoSeeder)->run();
        }
    }
}
