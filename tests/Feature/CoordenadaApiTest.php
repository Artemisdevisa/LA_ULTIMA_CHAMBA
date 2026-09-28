<?php

use App\Models\CoordenadaRecorrido;
use App\Models\Distrito;
use App\Models\Funcion;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Recorrido;
use App\Models\Turno;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function crearRecorridoParaApi(string $estado = 'en_curso'): Recorrido
{
    $funcionConductor = Funcion::firstOrCreate(['nombre' => 'Conductor'], ['descripcion' => 'Conduce']);
    $conductor = Personal::factory()->create(['funcion_id' => $funcionConductor->id]);
    $vehiculo = Vehiculo::factory()->create(['estado' => true]);
    $turno = Turno::create(['nombre' => 'Turno Día', 'hora_inicio' => '08:00:00', 'hora_fin' => '16:00:00']);
    $zona = Distrito::factory()->create();

    $programacion = Programacion::create([
        'zona_id' => $zona->id,
        'vehiculo_id' => $vehiculo->id,
        'conductor_id' => $conductor->id,
        'turno_id' => $turno->id,
        'dias_semana' => ['Lunes'],
        'fecha_inicio' => now()->toDateString(),
        'fecha_termino' => now()->toDateString(),
    ]);

    return Recorrido::create([
        'programacion_id' => $programacion->id,
        'fecha_ejecucion' => now()->toDateString(),
        'estado' => $estado,
        'hora_inicio_real' => now(),
        'conductor_id' => $conductor->id,
    ]);
}

it('guarda una coordenada GPS en tiempo real cuando el recorrido esta en curso', function () {
    $recorrido = crearRecorridoParaApi('en_curso');

    $payload = [
        'recorrido_id' => $recorrido->id,
        'latitud' => -12.046374,
        'longitud' => -77.042793,
    ];

    $response = $this->postJson(route('api.coordenadas.store'), $payload);

    $response->assertCreated()
        ->assertJsonStructure([
            'mensaje',
            'datos' => [
                'id',
                'recorrido_id',
                'latitud',
                'longitud',
                'registrado_en',
            ],
        ])
        ->assertJsonFragment([
            'recorrido_id' => $recorrido->id,
            'latitud' => -12.046374,
            'longitud' => -77.042793,
        ]);

    $this->assertDatabaseHas('coordenadas_recorrido', [
        'recorrido_id' => $recorrido->id,
        'latitud' => -12.046374,
        'longitud' => -77.042793,
    ]);

    $coordenada = CoordenadaRecorrido::where('recorrido_id', $recorrido->id)->first();
    expect($coordenada->registrado_en)->not->toBeNull();
});

it('rechaza las coordenadas con error 403 si el recorrido esta completado', function () {
    $recorrido = crearRecorridoParaApi('completado');

    $payload = [
        'recorrido_id' => $recorrido->id,
        'latitud' => -12.046374,
        'longitud' => -77.042793,
    ];

    $response = $this->postJson(route('api.coordenadas.store'), $payload);

    $response->assertStatus(403)
        ->assertJsonFragment([
            'error' => 'Recorrido no está en curso',
            'estado_actual' => 'completado',
        ]);

    $this->assertDatabaseEmpty('coordenadas_recorrido');
});

it('rechaza las coordenadas con error 403 si el recorrido esta pendiente', function () {
    $recorrido = crearRecorridoParaApi('pendiente');

    $payload = [
        'recorrido_id' => $recorrido->id,
        'latitud' => -12.046374,
        'longitud' => -77.042793,
    ];

    $response = $this->postJson(route('api.coordenadas.store'), $payload);

    $response->assertStatus(403)
        ->assertJsonFragment([
            'error' => 'Recorrido no está en curso',
            'estado_actual' => 'pendiente',
        ]);

    $this->assertDatabaseEmpty('coordenadas_recorrido');
});

it('valida que el recorrido_id exista en la base de datos', function () {
    $payload = [
        'recorrido_id' => 99999,
        'latitud' => -12.046374,
        'longitud' => -77.042793,
    ];

    $response = $this->postJson(route('api.coordenadas.store'), $payload);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['recorrido_id']);
});

it('valida que latitud y longitud sean campos obligatorios y numericos', function () {
    $recorrido = crearRecorridoParaApi('en_curso');

    $response = $this->postJson(route('api.coordenadas.store'), [
        'recorrido_id' => $recorrido->id,
        'latitud' => 'no-es-numero',
        'longitud' => null,
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['latitud', 'longitud']);
});
