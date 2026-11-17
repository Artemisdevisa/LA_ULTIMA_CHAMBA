<?php

use App\Models\Funcion;
use App\Models\Personal;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UsuariosDePruebaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('crea el administrador como personal con su propia contraseña y funcion Administrador', function () {
    $this->seed(UsuariosDePruebaSeeder::class);

    $admin = Personal::where('dni', '00000000')->firstOrFail();

    expect($admin->activo)->toBeTrue()
        ->and($admin->funcion->nombre)->toBe('Administrador')
        ->and($admin->password)->not->toBeNull();
});

it('da contraseña a todo el personal y crea ciudadanos aparte en users', function () {
    $conductor = Personal::factory()->create(['funcion_id' => Funcion::factory()->create(['acceso_app' => true])->id]);
    $barrendero = Personal::factory()->create(['funcion_id' => Funcion::factory()->create(['acceso_app' => false])->id]);

    $this->seed(UsuariosDePruebaSeeder::class);

    expect($conductor->fresh()->password)->not->toBeNull()
        ->and($barrendero->fresh()->password)->not->toBeNull()
        ->and(User::count())->toBe(2);
});

it('se puede ejecutar varias veces sin duplicar registros', function () {
    $this->seed(UsuariosDePruebaSeeder::class);
    $this->seed(UsuariosDePruebaSeeder::class);

    expect(User::count())->toBe(2)
        ->and(Personal::where('dni', '00000000')->count())->toBe(1);
});

it('el seeder general deja listos personal, cuentas y datos de zonas', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Personal::count())->toBeGreaterThanOrEqual(11)
        ->and(User::count())->toBe(2);

    $this->post(route('login.store'), ['email' => 'admin@muni.gob', 'password' => 'admin123'])
        ->assertRedirect(route('panel.dashboard'));
});
