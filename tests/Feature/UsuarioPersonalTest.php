<?php

use App\Models\Personal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

it('el personal con contraseña se autentica con sus propias credenciales', function () {
    $persona = Personal::factory()->create(['email' => 'conductor@example.com', 'password' => 'secreto123']);

    expect(Auth::attempt(['email' => 'conductor@example.com', 'password' => 'secreto123']))->toBeTrue()
        ->and(Auth::user()->is($persona))->toBeTrue();
});

it('el personal sin contraseña no puede autenticarse', function () {
    Personal::factory()->create(['email' => 'sincuenta@example.com', 'password' => null]);

    expect(Auth::attempt(['email' => 'sincuenta@example.com', 'password' => 'cualquiera']))->toBeFalse();
});

it('al eliminar al personal, ya no puede iniciar sesión', function () {
    $persona = Personal::factory()->create(['email' => 'borrado@example.com', 'password' => 'secreto123']);
    $persona->delete();

    expect(Auth::attempt(['email' => 'borrado@example.com', 'password' => 'secreto123']))->toBeFalse();
});

it('el personal y los ciudadanos tienen cuentas independientes, cada quien en su tabla', function () {
    Personal::factory()->create(['email' => 'duena@example.com', 'password' => 'secreto123']);
    User::factory()->create(['email' => 'duena@example.com']);

    expect(Personal::count())->toBe(1)
        ->and(User::count())->toBe(1);
});
