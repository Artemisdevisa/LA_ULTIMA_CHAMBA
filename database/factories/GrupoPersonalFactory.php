<?php

namespace Database\Factories;

use App\Models\Contrato;
use App\Models\Funcion;
use App\Models\GrupoPersonal;
use App\Models\Personal;
use App\Models\Turno;
use App\Models\Vehiculo;
use App\Models\Zona;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GrupoPersonal>
 */
class GrupoPersonalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => 'Grupo '.fake()->unique()->numberBetween(1, 99999),
            'turno_id' => Turno::firstOrCreate(['nombre' => 'Mañana'], ['hora_inicio' => '07:00', 'hora_fin' => '15:00'])->id,
            'zona_id' => Zona::factory(),
            'vehiculo_id' => Vehiculo::factory()->state(['estado' => true, 'capacidad_ocupantes' => 4]),
            'conductor_id' => fn () => $this->personalConFuncion('Conductor')->id,
            'dias_semana' => ['Lunes', 'Miércoles', 'Viernes'],
        ];
    }

    /**
     * Cada grupo nace con un ayudante.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (GrupoPersonal $grupo) {
            if ($grupo->ayudantes()->doesntExist()) {
                $grupo->ayudantes()->attach($this->personalConFuncion('Ayudante')->id);
            }
        });
    }

    /**
     * Persona con esa función y un contrato permanente vigente, como la que se puede elegir en un grupo.
     */
    private function personalConFuncion(string $funcion): Personal
    {
        $persona = Personal::factory()->create([
            'funcion_id' => Funcion::firstOrCreate(['nombre' => $funcion], ['descripcion' => $funcion])->id,
        ]);

        Contrato::factory()->create([
            'personal_id' => $persona->id,
            'tipo' => Contrato::TIPO_PERMANENTE,
            'fecha_inicio' => '2020-01-01',
            'fecha_termino' => null,
            'activo' => true,
        ]);

        return $persona;
    }
}
