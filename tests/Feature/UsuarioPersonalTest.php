<?php

use App\Models\Personal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('una cuenta puede existir sin estar ligada a ningún personal (administrador o vecino)', function () {
    $usuario = User::factory()->create(['personal_id' => null]);

    expect($usuario->personal_id)->toBeNull()
        ->and($usuario->personal)->toBeNull();
});

it('vincula la cuenta con su ficha de personal en los dos sentidos', function () {
    $persona = Personal::factory()->create();
    $usuario = User::factory()->create(['personal_id' => $persona->id]);

    expect($usuario->personal->is($persona))->toBeTrue()
        ->and($persona->usuario->is($usuario))->toBeTrue();
});

it('al eliminar al personal, su cuenta no se borra: queda desactivada', function () {
    $persona = Personal::factory()->create();
    $usuario = User::factory()->create(['personal_id' => $persona->id]);

    $this->delete(route('panel.personal.listado.destroy', $persona));

    expect(User::find($usuario->id))->not->toBeNull()
        ->and($usuario->fresh()->activo)->toBeFalse()
        ->and($usuario->fresh()->personal->is($persona))->toBeTrue();
});
