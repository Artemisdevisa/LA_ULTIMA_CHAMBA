<?php

use App\Models\Funcion;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Recorrido;
use App\Models\Resena;
use App\Models\Turno;
use App\Models\User;
use App\Models\Vehiculo;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-11-02 07:00:00');
    $this->actingAs(Personal::factory()->conAccesoPanelWeb()->create(), 'personal');
});
afterEach(fn () => Carbon::setTestNow());

/**
 * Días de recolección (lunes a viernes de noviembre) de una zona, como los crea el panel.
 *
 * @return list<Recorrido>
 */
function recorridosParaResenas(Zona $zona, string $turno = 'Mañana'): array
{
    $funcion = Funcion::firstOrCreate(['nombre' => 'Conductor'], ['descripcion' => 'Conduce', 'acceso_app' => true, 'requiere_cuenta' => true]);

    $programacion = Programacion::create([
        'zona_id' => $zona->id,
        'vehiculo_id' => Vehiculo::factory()->create(['estado' => true])->id,
        'conductor_id' => Personal::factory()->create(['funcion_id' => $funcion->id, 'activo' => true])->id,
        'turno_id' => Turno::create(['nombre' => $turno, 'hora_inicio' => '06:00:00', 'hora_fin' => '14:00:00'])->id,
        'dias_semana' => ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes'],
        'fecha_inicio' => '2026-11-02',
        'fecha_termino' => '2026-11-30',
        'estado' => Programacion::ESTADO_PENDIENTE,
    ]);
    $programacion->generarDias();

    return $programacion->recorridos()->orderBy('fecha_ejecucion')->get()->all();
}

function resenaDe(string $ciudadano, Recorrido $recorrido, int $estrellas, ?string $comentario = null): Resena
{
    $zonaId = $recorrido->programacion->zona_id;

    return Resena::create([
        'usuario_id' => User::factory()->create(['name' => $ciudadano, 'zona_id' => $zonaId])->id,
        'zona_id' => $zonaId,
        'recorrido_id' => $recorrido->id,
        'calificacion' => $estrellas,
        'comentario' => $comentario,
    ]);
}

it('muestra el mensaje de que aún no hay reseñas y las tarjetas en cero', function () {
    $this->get(route('panel.resenas'))
        ->assertOk()
        ->assertSee('Aún no hay reseñas')
        ->assertSee('id="sinResenas" class="tarjeta shadow-sm p-5 text-center "', false)
        ->assertSee('id="conResenas" class="d-none"', false);

    $this->getJson(route('panel.resenas'))
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('resumen', [
            'promedio' => 0,
            'total' => 0,
            'con_comentario' => 0,
            'porcentaje_con_comentario' => 0,
            'bajas' => 0,
        ]);
});

it('calcula el promedio, el total, las que tienen comentario y las de calificación baja', function () {
    $dias = recorridosParaResenas(Zona::factory()->create(['nombre' => 'Zona Norte']));

    resenaDe('Ana Torres', $dias[0], 5, 'Muy puntuales.');
    resenaDe('Jorge Medina', $dias[0], 4);
    resenaDe('Pedro Vargas', $dias[1], 2, 'Dejaron basura en la vereda.');
    resenaDe('Lucía Herrera', $dias[1], 1, '');

    // Promedio (5 + 4 + 2 + 1) / 4 = 3.0; un comentario vacío no cuenta como comentario
    expect(Resena::resumen())->toBe([
        'promedio' => 3.0,
        'total' => 4,
        'con_comentario' => 2,
        'porcentaje_con_comentario' => 50,
        'bajas' => 2,
    ]);

    // Con reseñas, el mensaje "sin reseñas" queda oculto y se muestran los filtros y la tabla
    $this->get(route('panel.resenas'))
        ->assertOk()
        ->assertSee('id="sinResenas" class="tarjeta shadow-sm p-5 text-center d-none"', false)
        ->assertSee('id="conResenas" class=""', false);
});

it('devuelve las filas de la tabla con ciudadano, zona, recorrido, calificación y comentario', function () {
    $dias = recorridosParaResenas(Zona::factory()->create(['nombre' => 'Zona Norte']), 'Tarde');
    resenaDe('Ana Torres', $dias[0], 4, 'Buen servicio, llegaron a tiempo.');

    $this->getJson(route('panel.resenas'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.ciudadano', 'Ana Torres')
        ->assertJsonPath('data.0.zona', 'Zona Norte')
        ->assertJsonPath('data.0.recorrido', '02/11/2026 · Tarde')
        ->assertJsonPath('data.0.calificacion', 4)
        ->assertJsonPath('data.0.comentario', 'Buen servicio, llegaron a tiempo.')
        ->assertJsonPath('data.0.fecha.mostrar', '02/11/2026 07:00');
});

it('filtra por zona, por calificación y por texto, sin cambiar las tarjetas de resumen', function () {
    $norte = recorridosParaResenas(Zona::factory()->create(['nombre' => 'Zona Norte']));
    $sur = recorridosParaResenas(Zona::factory()->create(['nombre' => 'Zona Sur']));

    resenaDe('Ana Torres', $norte[0], 5, 'Muy puntuales.');
    resenaDe('Jorge Medina', $norte[1], 2, 'Llegaron tarde.');
    resenaDe('Pedro Vargas', $sur[0], 2, 'Dejaron basura en la vereda.');

    $zonaSurId = $sur[0]->programacion->zona_id;

    $this->getJson(route('panel.resenas', ['zona_id' => $zonaSurId]))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.ciudadano', 'Pedro Vargas')
        ->assertJsonPath('resumen.total', 3);

    $this->getJson(route('panel.resenas', ['calificacion' => 2]))
        ->assertJsonCount(2, 'data');

    // El texto se busca en el comentario, el nombre del ciudadano y el nombre de la zona
    $this->getJson(route('panel.resenas', ['buscar' => 'basura']))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.ciudadano', 'Pedro Vargas');
    $this->getJson(route('panel.resenas', ['buscar' => 'Ana']))
        ->assertJsonCount(1, 'data');
    $this->getJson(route('panel.resenas', ['buscar' => 'Norte']))
        ->assertJsonCount(2, 'data');
});

it('rechaza una calificación fuera de 1 a 5 en el filtro', function () {
    $this->getJson(route('panel.resenas', ['calificacion' => 7]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('calificacion');
});

it('no deja ver las reseñas sin iniciar sesión en el panel', function () {
    auth('personal')->logout();

    $this->get(route('panel.resenas'))->assertRedirect(route('login'));
});
