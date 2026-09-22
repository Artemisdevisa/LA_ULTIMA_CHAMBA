<?php

use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ---------- Roles (CRUD normal) ----------

it('muestra la lista de roles', function () {
    Rol::factory()->create(['nombre' => 'Administrador']);

    $this->get(route('panel.usuarios-roles.roles.index'))
        ->assertOk()
        ->assertSee('Administrador');
});

it('crea un rol', function () {
    $this->post(route('panel.usuarios-roles.roles.store'), [
        'nombre' => 'Supervisor',
        'descripcion' => 'Supervisa las rutas',
    ])->assertRedirect(route('panel.usuarios-roles.roles.index'));

    $this->assertDatabaseHas('roles', ['nombre' => 'Supervisor']);
});

it('no permite roles con nombre repetido', function () {
    Rol::factory()->create(['nombre' => 'Supervisor']);

    $this->post(route('panel.usuarios-roles.roles.store'), ['nombre' => 'Supervisor'])
        ->assertSessionHasErrors('nombre');
});

it('actualiza un rol', function () {
    $rol = Rol::factory()->create();

    $this->put(route('panel.usuarios-roles.roles.update', $rol), [
        'nombre' => 'Editor',
        'descripcion' => 'Edita contenido',
    ])->assertSessionHasNoErrors();

    expect($rol->fresh()->nombre)->toBe('Editor');
});

it('no elimina un rol que tiene usuarios asignados', function () {
    $rol = Rol::factory()->create();
    $usuario = User::factory()->create();
    $usuario->roles()->attach($rol);

    $this->delete(route('panel.usuarios-roles.roles.destroy', $rol))
        ->assertSessionHas('error');

    $this->assertModelExists($rol);
});

it('elimina un rol sin usuarios asignados', function () {
    $rol = Rol::factory()->create();

    $this->delete(route('panel.usuarios-roles.roles.destroy', $rol))
        ->assertRedirect(route('panel.usuarios-roles.roles.index'));

    $this->assertModelMissing($rol);
});

// ---------- Usuarios (relación muchos-a-muchos, no es un CRUD) ----------

it('muestra los usuarios con los roles que tienen asignados', function () {
    $usuario = User::factory()->create(['name' => 'Carlos Vega']);
    $rol = Rol::factory()->create(['nombre' => 'Administrador']);
    $usuario->roles()->attach($rol);

    $this->get(route('panel.usuarios-roles.usuarios.index'))
        ->assertOk()
        ->assertSee('Carlos Vega')
        ->assertSee('Administrador');
});

it('asigna roles nuevos a un usuario sin roles', function () {
    $usuario = User::factory()->create();
    $rolUno = Rol::factory()->create();
    $rolDos = Rol::factory()->create();

    $this->put(route('panel.usuarios-roles.usuarios.update', $usuario), [
        'roles' => [$rolUno->id, $rolDos->id],
    ])->assertRedirect(route('panel.usuarios-roles.usuarios.index'));

    expect($usuario->roles()->pluck('roles.id')->sort()->values()->all())
        ->toBe([$rolUno->id, $rolDos->id]);
});

it('sync reemplaza los roles del usuario en vez de acumularlos', function () {
    $usuario = User::factory()->create();
    $rolViejo = Rol::factory()->create();
    $rolNuevo = Rol::factory()->create();
    $usuario->roles()->attach($rolViejo);

    $this->put(route('panel.usuarios-roles.usuarios.update', $usuario), [
        'roles' => [$rolNuevo->id],
    ]);

    $idsRestantes = $usuario->roles()->pluck('roles.id')->all();

    expect($idsRestantes)->toBe([$rolNuevo->id])
        ->and($idsRestantes)->not->toContain($rolViejo->id);
});

it('quita todos los roles cuando no llega ninguno marcado', function () {
    $usuario = User::factory()->create();
    $rol = Rol::factory()->create();
    $usuario->roles()->attach($rol);

    $this->put(route('panel.usuarios-roles.usuarios.update', $usuario), [])
        ->assertSessionHasNoErrors();

    expect($usuario->roles()->count())->toBe(0);
});

it('no permite asignar un rol que no existe', function () {
    $usuario = User::factory()->create();

    $this->put(route('panel.usuarios-roles.usuarios.update', $usuario), [
        'roles' => [999],
    ])->assertSessionHasErrors('roles.0');
});
