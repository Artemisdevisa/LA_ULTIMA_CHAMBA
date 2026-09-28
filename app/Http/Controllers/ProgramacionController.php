<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Distrito;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Turno;
use App\Models\Vehiculo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class ProgramacionController extends Controller
{
    /**
     * Listado principal de programaciones y catálogos iniciales.
     */
    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q'));

        $programaciones = Programacion::with(['vehiculo.modelo', 'conductor', 'ayudantes', 'turno', 'zona'])
            ->when($busqueda !== '', function ($query) use ($busqueda) {
                $query->whereHas('conductor', function ($q) use ($busqueda) {
                    $q->where('nombres', 'like', "%{$busqueda}%")
                        ->orWhere('apellido_paterno', 'like', "%{$busqueda}%")
                        ->orWhere('apellido_materno', 'like', "%{$busqueda}%")
                        ->orWhere('dni', 'like', "%{$busqueda}%");
                })->orWhereHas('vehiculo', function ($q) use ($busqueda) {
                    $q->where('placa', 'like', "%{$busqueda}%");
                })->orWhereHas('turno', function ($q) use ($busqueda) {
                    $q->where('nombre', 'like', "%{$busqueda}%");
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $vehiculos = Vehiculo::where('estado', true)->with('modelo')->orderBy('placa')->get();
        $hoy = now()->toDateString();
        $tiposContratados = [Contrato::TIPO_PERMANENTE, Contrato::TIPO_EVENTUAL, 'contratado'];

        $asignadosEnPantalla = $programaciones->pluck('conductor_id')
            ->merge($programaciones->flatMap(fn ($p) => $p->ayudantes->pluck('id')))
            ->filter();

        // Catálogos filtrados: Solo personal contratado (no nombrado) y sin vacaciones hoy
        $conductores = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Conductor'))
            ->where(fn ($q) => $q->conContratoVigente($hoy, null, $tiposContratados)->sinVacacionesEn($hoy)->orWhereIn('id', $asignadosEnPantalla))
            ->ordenado()->get();

        $ayudantes = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Ayudante'))
            ->where(fn ($q) => $q->conContratoVigente($hoy, null, $tiposContratados)->sinVacacionesEn($hoy)->orWhereIn('id', $asignadosEnPantalla))
            ->ordenado()->get();

        $turnos = Turno::orderBy('hora_inicio')->get();
        $zonas = Distrito::orderBy('nombre')->get();

        return view('panel.programaciones.Index', compact(
            'programaciones',
            'vehiculos',
            'conductores',
            'ayudantes',
            'turnos',
            'zonas',
            'busqueda'
        ));
    }

    /**
     * Endpoint para precargar y filtrar vehículos, personal y turnos por Zona.
     */
    public function getDatosPorZona(Request $request, Distrito $zona): JsonResponse
    {
        $desde = $request->query('fecha_inicio', now()->toDateString());
        $hasta = $request->query('fecha_termino', $desde);
        $tiposContratados = [Contrato::TIPO_PERMANENTE, Contrato::TIPO_EVENTUAL, 'contratado'];

        $vehiculos = Vehiculo::where('estado', true)->with('modelo')->orderBy('placa')->get();
        $turnos = Turno::orderBy('hora_inicio')->get();

        // Conductores contratados y sin vacaciones que se superpongan
        $conductores = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Conductor'))
            ->conContratoVigente($desde, $hasta, $tiposContratados)
            ->sinVacacionesEn($desde, $hasta)
            ->ordenado()
            ->get();

        // Ayudantes contratados y sin vacaciones que se superpongan
        $ayudantes = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Ayudante'))
            ->conContratoVigente($desde, $hasta, $tiposContratados)
            ->sinVacacionesEn($desde, $hasta)
            ->ordenado()
            ->get();

        return response()->json([
            'zona' => $zona,
            'vehiculos' => $vehiculos->map(fn ($v) => [
                'id' => $v->id,
                'placa' => $v->placa,
                'modelo' => $v->modelo?->nombre ?? '',
            ]),
            'turnos' => $turnos,
            'conductores' => $conductores->map(fn ($c) => [
                'id' => $c->id,
                'nombre' => $c->nombre_completo,
            ]),
            'ayudantes' => $ayudantes->map(fn ($a) => [
                'id' => $a->id,
                'nombre' => $a->nombre_completo,
            ]),
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('panel.programaciones.index');
    }

    /**
     * Registra una nueva programación con sus ayudantes dinámicos.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);
        $ayudantes = $datos['ayudantes'] ?? [];
        unset($datos['ayudantes']);

        $programacion = Programacion::create($datos);
        $programacion->ayudantes()->sync($ayudantes);

        return redirect()->route('panel.programaciones.index')->with('exito', 'Programación registrada correctamente.');
    }

    public function show(Programacion $programacion): RedirectResponse
    {
        return redirect()->route('panel.programaciones.index');
    }

    public function edit(Programacion $programacion): RedirectResponse
    {
        return redirect()->route('panel.programaciones.index');
    }

    /**
     * Actualiza una programación existente y sincroniza sus ayudantes.
     */
    public function update(Request $request, Programacion $programacion): RedirectResponse
    {
        $datos = $this->validar($request, $programacion);
        $ayudantes = $datos['ayudantes'] ?? [];
        unset($datos['ayudantes']);

        $programacion->update($datos);
        $programacion->ayudantes()->sync($ayudantes);

        return redirect()->route('panel.programaciones.index')->with('exito', 'Programación actualizada correctamente.');
    }

    /**
     * Actualización masiva de Turno o Vehículo para múltiples programaciones.
     */
    public function actualizacionMasiva(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'programacion_ids' => ['required', 'array', 'min:1'],
            'programacion_ids.*' => ['required', 'exists:programaciones,id'],
            'turno_id' => ['nullable', 'exists:turnos,id'],
            'vehiculo_id' => ['nullable', 'exists:vehicle,id'],
        ], [
            'programacion_ids.required' => 'Debe seleccionar al menos una programación de la tabla.',
            'programacion_ids.min' => 'Debe seleccionar al menos una programación de la tabla.',
        ]);

        if (empty($datos['turno_id']) && empty($datos['vehiculo_id'])) {
            return back()->with('error', 'Debe seleccionar al menos un campo a modificar (Turno o Vehículo).');
        }

        $campos = array_filter([
            'turno_id' => $datos['turno_id'] ?? null,
            'vehiculo_id' => $datos['vehiculo_id'] ?? null,
        ]);

        Programacion::whereIn('id', $datos['programacion_ids'])->update($campos);

        $total = count($datos['programacion_ids']);

        return redirect()->route('panel.programaciones.index')
            ->with('exito', "Se actualizaron {$total} programaciones correctamente.");
    }

    /**
     * Eliminación de programación con validación defensiva de recorridos.
     */
    public function destroy(Programacion $programacion): RedirectResponse
    {
        if ($programacion->recorridos()->exists()) {
            return back()->with('error', 'No se puede eliminar una programación que tiene recorridos registrados.');
        }

        $programacion->ayudantes()->detach();
        $programacion->delete();

        return redirect()->route('panel.programaciones.index')->with('exito', 'Programación eliminada correctamente.');
    }

    /**
     * Valida los datos, ayudantes dinámicos, contratos, vacaciones y unicidad compuesta.
     *
     * @return array<string, mixed>
     */
    private function validar(Request $request, ?Programacion $programacion = null): array
    {
        $reglas = [
            'zona_id' => ['required', 'exists:distritos,id'],
            'vehiculo_id' => ['required', 'exists:vehicle,id'],
            'conductor_id' => ['required', 'exists:personal,id'],
            'ayudantes' => ['required', 'array', 'min:1'],
            'ayudantes.*' => ['required', 'exists:personal,id', 'distinct'],
            'turno_id' => ['required', 'exists:turnos,id'],
            'dias_semana' => ['required', 'array', 'min:1'],
            'dias_semana.*' => ['required', 'string'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_termino' => ['required', 'date', 'after_or_equal:fecha_inicio'],
        ];

        $mensajes = [
            'ayudantes.required' => 'Debe asignar al menos un ayudante a la programación.',
            'ayudantes.min' => 'Debe asignar al menos un ayudante a la programación.',
            'ayudantes.*.distinct' => 'No puede seleccionar al mismo ayudante más de una vez.',
            'dias_semana.required' => 'Debe seleccionar al menos un día de la semana.',
            'dias_semana.min' => 'Debe seleccionar al menos un día de la semana.',
            'fecha_termino.after_or_equal' => 'La fecha de término debe ser igual o posterior a la fecha de inicio.',
        ];

        $validador = Validator::make($request->all(), $reglas, $mensajes);

        $validador->after(function ($validador) use ($request, $programacion) {
            $turnoId = $request->input('turno_id');
            $fechaInicio = $request->input('fecha_inicio');
            $fechaTermino = $request->input('fecha_termino');
            $vehiculoId = $request->input('vehiculo_id');
            $conductorId = $request->input('conductor_id');
            $ayudantes = (array) $request->input('ayudantes', []);

            if (! $turnoId || ! $fechaInicio || ! $fechaTermino) {
                return;
            }

            // 1. Conductor no puede estar en la lista de ayudantes
            if ($conductorId && in_array((int) $conductorId, array_map('intval', $ayudantes), true)) {
                $validador->errors()->add('conductor_id', 'El conductor no puede ser asignado también como ayudante.');
                $validador->errors()->add('ayudantes', 'El conductor no puede repetirse en la lista de ayudantes.');
            }

            // 2. Personal contratado (no nombrado) y sin vacaciones en el período
            $tiposContratados = [Contrato::TIPO_PERMANENTE, Contrato::TIPO_EVENTUAL, 'contratado'];

            if ($conductorId) {
                $conductorContratado = Personal::whereKey($conductorId)
                    ->conContratoVigente($fechaInicio, $fechaTermino, $tiposContratados)
                    ->exists();

                if (! $conductorContratado) {
                    $validador->errors()->add('conductor_id', 'El conductor debe tener un contrato vigente no nombrado.');
                }

                $conductorSinVacaciones = Personal::whereKey($conductorId)
                    ->sinVacacionesEn($fechaInicio, $fechaTermino)
                    ->exists();

                if (! $conductorSinVacaciones) {
                    $validador->errors()->add('conductor_id', 'El conductor tiene vacaciones que se superponen con las fechas del turno.');
                }
            }

            foreach ($ayudantes as $ayudanteId) {
                if (! $ayudanteId) {
                    continue;
                }

                $ayudanteContratado = Personal::whereKey($ayudanteId)
                    ->conContratoVigente($fechaInicio, $fechaTermino, $tiposContratados)
                    ->exists();

                if (! $ayudanteContratado) {
                    $validador->errors()->add('ayudantes', 'Uno o más ayudantes no cuentan con un contrato vigente no nombrado.');
                    break;
                }

                $ayudanteSinVacaciones = Personal::whereKey($ayudanteId)
                    ->sinVacacionesEn($fechaInicio, $fechaTermino)
                    ->exists();

                if (! $ayudanteSinVacaciones) {
                    $validador->errors()->add('ayudantes', 'Uno o más ayudantes tienen vacaciones que se superponen con las fechas del turno.');
                    break;
                }
            }

            // 3. Unicidad Compuesta: no coincidir en Turno, Vehículo, Conductor ni Ayudantes para fechas superpuestas
            $superpuestas = Programacion::with('ayudantes')
                ->where('turno_id', $turnoId)
                ->whereDate('fecha_inicio', '<=', $fechaTermino)
                ->whereDate('fecha_termino', '>=', $fechaInicio)
                ->when($programacion, fn ($q) => $q->where('id', '!=', $programacion->id))
                ->get();

            foreach ($superpuestas as $existente) {
                if ($vehiculoId && (int) $existente->vehiculo_id === (int) $vehiculoId) {
                    $validador->errors()->add('vehiculo_id', 'El vehículo ya está asignado a otra programación en el mismo turno con fechas superpuestas.');
                }

                if ($conductorId) {
                    $conductorEnUso = (int) $existente->conductor_id === (int) $conductorId
                        || $existente->ayudantes->contains('id', (int) $conductorId);

                    if ($conductorEnUso) {
                        $validador->errors()->add('conductor_id', 'El conductor seleccionado ya tiene una asignación en este turno con fechas superpuestas.');
                    }
                }

                foreach ($ayudantes as $ayudanteId) {
                    $ayudanteEnUso = (int) $existente->conductor_id === (int) $ayudanteId
                        || $existente->ayudantes->contains('id', (int) $ayudanteId);

                    if ($ayudanteEnUso) {
                        $validador->errors()->add('ayudantes', 'Uno o más ayudantes ya están asignados a otra programación en el mismo turno con fechas superpuestas.');
                        break;
                    }
                }
            }
        });

        return $validador->validate();
    }
}
