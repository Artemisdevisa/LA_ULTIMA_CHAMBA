<?php

use App\Models\Funcion;
use App\Models\Personal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('sube la foto de una persona existente de forma asincrónica y borra la anterior', function () {
    Storage::fake('public');
    $anterior = UploadedFile::fake()->image('vieja.jpg')->store('personal', 'public');
    $persona = Personal::factory()->create(['imagen' => $anterior]);

    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal')
        ->postJson(route('panel.personal.listado.foto', $persona), [
            'imagen' => UploadedFile::fake()->image('nueva.jpg'),
        ])
        ->assertOk()
        ->assertJsonStructure(['url']);

    Storage::disk('public')->assertMissing($anterior);
    expect($persona->fresh()->imagen)->not->toBe($anterior);
});

it('rechaza un archivo que no es imagen al subir la foto', function () {
    Storage::fake('public');
    $persona = Personal::factory()->create(['imagen' => null]);

    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal')
        ->postJson(route('panel.personal.listado.foto', $persona), [
            'imagen' => UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf'),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['imagen']);
});

it('crea y edita personal por fetch (json), devolviendo mensaje de exito o errores de validacion', function () {
    Storage::fake('public');
    $funcion = Funcion::factory()->create(['requiere_cuenta' => false]);

    $datosValidos = [
        'nombres' => 'Marco', 'apellido_paterno' => 'Pardo', 'apellido_materno' => 'Leon',
        'dni' => '55667788', 'email' => 'marco@example.com', 'fecha_nacimiento' => '1990-01-01',
        'funcion_id' => $funcion->id, 'activo' => '1', 'direccion' => 'Av. Principal 123, Ciudad',
        'password' => 'secret123', 'imagen' => UploadedFile::fake()->image('foto.jpg'),
    ];

    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal')
        ->postJson(route('panel.personal.listado.store'), $datosValidos)
        ->assertOk()
        ->assertJsonStructure(['mensaje']);

    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal')
        ->postJson(route('panel.personal.listado.store'), ['nombres' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nombres', 'dni', 'email']);

    $persona = Personal::where('dni', '55667788')->firstOrFail();
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal')
        ->putJson(route('panel.personal.listado.update', $persona), array_merge($datosValidos, ['nombres' => 'Marco Actualizado', 'imagen' => null]))
        ->assertOk()
        ->assertJsonStructure(['mensaje']);

    expect($persona->fresh()->nombres)->toBe('Marco Actualizado');
});
