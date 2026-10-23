<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Distrito;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Turno;
use App\Models\Vehiculo;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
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
        $tiposContratados = Contrato::TIPOS;

        $asignadosEnPantalla = $programaciones->pluck('conductor_id')
            ->merge($programaciones->flatMap(fn ($p) => $p->ayudantes->pluck('id')))
            ->filter();

        // Catálogos filtrados: solo personal con contrato vigente y sin vacaciones hoy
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
        $tiposContratados = Contrato::TIPOS;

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

        $seleccionadas = Programacion::with('ayudantes')->whereIn('id', $datos['programacion_ids'])->get();
        $problemas = $this->problemasDeActualizacionMasiva($seleccionadas, $campos);

        if ($problemas !== []) {
            return back()->withErrors(['programacion_ids' => $problemas]);
        }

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
            'dias_semana.*' => ['required', Rule::in(Programacion::DIAS_SEMANA), 'distinct'],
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

            // 1.1 Cada persona debe tener la función que le corresponde
            if ($conductorId && ! $this->tieneFuncion($conductorId, 'Conductor')) {
                $validador->errors()->add('conductor_id', 'La persona seleccionada como conductor no tiene la función de Conductor.');
            }

            $ayudantesValidos = array_filter($ayudantes);

            foreach ($ayudantesValidos as $ayudanteId) {
                if (! $this->tieneFuncion($ayudanteId, 'Ayudante')) {
                    $validador->errors()->add('ayudantes', 'Uno o más ayudantes no tienen la función de Ayudante.');
                    break;
                }
            }

            // 1.2 El vehículo debe estar activo (salvo que ya fuera el de esta programación) y alcanzar para todo el personal
            $vehiculo = $vehiculoId ? Vehiculo::find($vehiculoId) : null;

            if ($vehiculo) {
                if (! $vehiculo->estado && $programacion?->vehiculo_id !== $vehiculo->id) {
                    $validador->errors()->add('vehiculo_id', 'El vehículo seleccionado está inactivo.');
                }

                $personasAsignadas = ($conductorId ? 1 : 0) + count($ayudantesValidos);

                if ($personasAsignadas > $vehiculo->capacidad_ocupantes) {
                    $validador->errors()->add('ayudantes', "El vehículo solo admite {$vehiculo->capacidad_ocupantes} personas (conductor incluido) y se asignaron {$personasAsignadas}.");
                }
            }

            // 2. Personal con contrato vigente y sin vacaciones en el período
            $tiposContratados = Contrato::TIPOS;

            if ($conductorId) {
                $conductorContratado = Personal::whereKey($conductorId)
                    ->conContratoVigente($fechaInicio, $fechaTermino, $tiposContratados)
                    ->exists();

                if (! $conductorContratado) {
                    $validador->errors()->add('conductor_id', 'El conductor debe tener un contrato vigente.');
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
                    $validador->errors()->add('ayudantes', 'Uno o más ayudantes no cuentan con un contrato vigente.');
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
                foreach ($this->choques($vehiculoId, $conductorId, $ayudantes, $existente) as $campo => $mensaje) {
                    $validador->errors()->add($campo, $mensaje);
                }
            }
        });

        return $validador->validate();
    }

    private function tieneFuncion(mixed $personalId, string $funcion): bool
    {
        return Personal::whereKey($personalId)->whereHas('funcion', fn ($q) => $q->where('nombre', $funcion))->exists();
    }

    /**
     * Qué recursos (vehículo, conductor, ayudantes) de una asignación ya están usados por
     * otra programación del mismo turno con fechas superpuestas. El llamador filtra turno y fechas.
     *
     * @param  array<int, mixed>  $ayudantes
     * @return array<string, string> campo => mensaje
     */
    private function choques(mixed $vehiculoId, mixed $conductorId, array $ayudantes, Programacion $existente): array
    {
        $choques = [];

        if ($vehiculoId && (int) $existente->vehiculo_id === (int) $vehiculoId) {
            $choques['vehiculo_id'] = 'El vehículo ya está asignado a otra programación en el mismo turno con fechas superpuestas.';
        }

        if ($conductorId && ((int) $existente->conductor_id === (int) $conductorId
            || $existente->ayudantes->contains('id', (int) $conductorId))) {
            $choques['conductor_id'] = 'El conductor seleccionado ya tiene una asignación en este turno con fechas superpuestas.';
        }

        foreach (array_filter($ayudantes) as $ayudanteId) {
            if ((int) $existente->conductor_id === (int) $ayudanteId
                || $existente->ayudantes->contains('id', (int) $ayudanteId)) {
                $choques['ayudantes'] = 'Uno o más ayudantes ya están asignados a otra programación en el mismo turno con fechas superpuestas.';
                break;
            }
        }

        return $choques;
    }

    /**
     * Revisa cada programación como quedaría tras el cambio masivo: vehículo activo y sin choques
     * con las programaciones que no se están modificando ni entre las propias seleccionadas.
     *
     * @param  EloquentCollection<int, Programacion>  $seleccionadas
     * @param  array<string, mixed>  $cambios
     * @return array<int, string>
     */
    private function problemasDeActualizacionMasiva(EloquentCollection $seleccionadas, array $cambios): array
    {
        $problemas = [];

        if (isset($cambios['vehiculo_id']) && ! Vehiculo::whereKey($cambios['vehiculo_id'])->where('estado', true)->exists()) {
            $problemas[] = 'El vehículo seleccionado está inactivo.';
        }

        $resultantes = $seleccionadas->map(fn (Programacion $p) => (object) [
            'id' => $p->id,
            'turno_id' => $cambios['turno_id'] ?? $p->turno_id,
            'vehiculo_id' => $cambios['vehiculo_id'] ?? $p->vehiculo_id,
            'programacion' => $p,
        ]);

        foreach ($resultantes as $nueva) {
            $original = $nueva->programacion;
            $ayudantes = $original->ayudantes->pluck('id')->all();
            $vehiculo = Vehiculo::find($nueva->vehiculo_id);
            $personas = count($ayudantes) + 1;

            if ($vehiculo && $personas > $vehiculo->capacidad_ocupantes) {
                $problemas[] = "Programación #{$original->id}: el vehículo {$vehiculo->placa} solo admite {$vehiculo->capacidad_ocupantes} personas y la programación tiene {$personas}.";
            }

            $otras = Programacion::with('ayudantes')
                ->where('turno_id', $nueva->turno_id)
                ->whereDate('fecha_inicio', '<=', $original->fecha_termino)
                ->whereDate('fecha_termino', '>=', $original->fecha_inicio)
                ->whereNotIn('id', $seleccionadas->pluck('id'))
                ->get();

            // Las otras seleccionadas, con el turno y vehículo que tendrían después del cambio
            $otrasSeleccionadas = $resultantes
                ->where('id', '!=', $nueva->id)
                ->where('turno_id', $nueva->turno_id)
                ->filter(fn ($o) => $o->programacion->fecha_inicio <= $original->fecha_termino
                    && $o->programacion->fecha_termino >= $original->fecha_inicio)
                ->map(function ($o) {
                    $copia = $o->programacion->replicate();
                    $copia->id = $o->id;
                    $copia->vehiculo_id = $o->vehiculo_id;
                    $copia->setRelation('ayudantes', $o->programacion->ayudantes);

                    return $copia;
                });

            foreach ($otras->concat($otrasSeleccionadas) as $existente) {
                foreach ($this->choques($nueva->vehiculo_id, $original->conductor_id, $ayudantes, $existente) as $mensaje) {
                    $problemas[] = "Programación #{$original->id}: {$mensaje}";
                }
            }
        }

        return array_values(array_unique($problemas));
    }
}
