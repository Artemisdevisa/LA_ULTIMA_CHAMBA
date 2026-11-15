<?php

use App\Models\Personal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

it('redirige al login todas las secciones del panel sin sesion', function (string $ruta) {
    $this->get('/panel'.$ruta)->assertRedirect(route('login'));
})->with([
    '', '/personal', '/personal/listado', '/zonas', '/zonas/zonas-servicio',
    '/programaciones', '/programacion', '/recorridos', '/recorrido',
    '/turnos', '/feriados', '/grupos-personal', '/usuarios-roles',
    '/usuarios-roles/usuarios', '/resenas', '/reportes', '/vehiculos',
    '/cambios/historial', '/cambios/motivos',
]);

it('devuelve 401 al acceder al panel por AJAX sin sesion', function () {
    $this->getJson(route('panel.dashboard'))->assertUnauthorized();
});

it('bloquea las operaciones de los otros modulos sin sesion', function (string $metodo, string $ruta) {
    $this->call($metodo, '/panel'.$ruta)->assertRedirect(route('login'));
})->with([
    ['POST', '/personal/listado'], ['PUT', '/personal/listado/1'], ['DELETE', '/personal/listado/1'],
    ['POST', '/zonas/zonas-servicio'], ['PATCH', '/zonas/zonas-servicio/1/estado'],
    ['POST', '/turnos'], ['PUT', '/turnos/1'], ['DELETE', '/turnos/1'],
    ['POST', '/feriados/cargar'], ['PATCH', '/feriados/1/estado'],
    ['POST', '/grupos-personal'], ['PATCH', '/grupos-personal/1/estado'],
    ['PATCH', '/usuarios-roles/usuarios/1/estado'],
]);

it('no permite entrar al panel con la cuenta de un ciudadano', function () {
    $this->actingAs(User::factory()->create(), 'web')
        ->get(route('panel.dashboard'))->assertRedirect(route('login'));
});

it('permite acceder al panel al personal activo autorizado sin almacenar la pagina en cache', function () {
    $respuesta = $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal')
        ->get(route('panel.dashboard'))->assertOk();

    expect($respuesta->headers->hasCacheControlDirective('no-store'))->toBeTrue();
});

it('muestra un formulario POST para cerrar sesion desde el panel', function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal')
        ->get(route('panel.dashboard'))
        ->assertSee('<form method="POST" action="'.route('logout').'"', false);
});

it('cierra la sesion y rechaza volver al panel por la URL', function () {
    $personal = Personal::factory()->conAccesoPanelWeb()->create(['password' => 'ClaveDePrueba123!']);
    $this->post(route('login.store'), ['email' => $personal->email, 'password' => 'ClaveDePrueba123!'])
        ->assertRedirect(route('panel.dashboard'));

    $this->post(route('logout'))->assertRedirect(route('login'));

    $this->assertGuest('personal');
    $this->get(route('panel.dashboard'))->assertRedirect(route('login'));
});

it('cierra la sesion del panel aunque el guard predeterminado sea otro', function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal');
    Auth::shouldUse('web');

    $this->post(route('logout'))->assertRedirect(route('login'));

    $this->assertGuest('personal');
});

it('bloquea al personal desactivado aunque conserve su sesion', function () {
    $personal = Personal::factory()->conAccesoPanelWeb()->create(['activo' => false]);

    $this->actingAs($personal, 'personal')->get(route('panel.dashboard'))->assertForbidden();
});

it('bloquea al personal sin permiso web en el resto del panel', function () {
    $personal = Personal::factory()->conAccesoPanelWeb()->create();
    $personal->funcion->update(['acceso_panel' => false]);

    $this->actingAs($personal, 'personal')->get(route('panel.personal.index'))->assertForbidden();
});

it('invalida el token para recordar sesion al cerrar sesion', function () {
    $personal = Personal::factory()->conAccesoPanelWeb()->create(['password' => 'ClaveDePrueba123!']);
    $this->post(route('login.store'), ['email' => $personal->email, 'password' => 'ClaveDePrueba123!', 'remember' => true]);
    $tokenAnterior = $personal->fresh()->remember_token;

    $this->post(route('logout'))->assertRedirect(route('login'));

    expect($personal->fresh()->remember_token)->not->toBe($tokenAnterior);
    $this->assertGuest('personal');
});

it('inicia la sesion de personal aunque el guard predeterminado sea web', function () {
    $personal = Personal::factory()->conAccesoPanelWeb()->create(['password' => 'ClaveDePrueba123!']);
    Auth::shouldUse('web');

    $this->post(route('login.store'), ['email' => $personal->email, 'password' => 'ClaveDePrueba123!'])
        ->assertRedirect(route('panel.dashboard'));

    $this->assertAuthenticatedAs($personal, 'personal');
    $this->assertGuest('web');
});

it('rechaza el login si se elimino la funcion del personal', function () {
    $personal = Personal::factory()->conAccesoPanelWeb()->create(['password' => 'ClaveDePrueba123!']);
    $personal->funcion->delete();

    $this->post(route('login.store'), ['email' => $personal->email, 'password' => 'ClaveDePrueba123!'])
        ->assertSessionHasErrors('email');

    $this->assertGuest('personal');
});

it('permite cerrar sesion al personal desactivado', function () {
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(['activo' => false]), 'personal')
        ->post(route('logout'))->assertRedirect(route('login'));

    $this->assertGuest('personal');
});
