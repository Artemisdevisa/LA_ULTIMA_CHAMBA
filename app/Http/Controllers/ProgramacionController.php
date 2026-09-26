<?php

namespace App\Http\Controllers;

use App\Models\Distrito;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Turno;
use App\Models\Vehiculo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class ProgramacionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q'));

        $programaciones = Programacion::with(['vehiculo.modelo', 'conductor', 'ayudante', 'turno', 'zona'])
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
        $asignadosEnPantalla = $programaciones->pluck('conductor_id')->merge($programaciones->pluck('ayudante_id'))->filter();
        $conductores = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Conductor'))
            ->where(fn ($q) => $q->conContratoVigente($hoy)->sinVacacionesEn($hoy)->orWhereIn('id', $asignadosEnPantalla))
            ->ordenado()->get();
        $ayudantes = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Ayudante'))
            ->where(fn ($q) => $q->conContratoVigente($hoy)->sinVacacionesEn($hoy)->orWhereIn('id', $asignadosEnPantalla))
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
     * Show the form for creating a new resource.
     */
    public function create(): RedirectResponse
    {
        return redirect()->route('panel.programaciones.index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);

        Programacion::create($datos);

        return redirect()->route('panel.programaciones.index')->with('exito', 'Programación registrada correctamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Programacion $programacion): RedirectResponse
    {
        return redirect()->route('panel.programaciones.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Programacion $programacion): RedirectResponse
    {
        return redirect()->route('panel.programaciones.index');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Programacion $programacion): RedirectResponse
    {
        $datos = $this->validar($request, $programacion);

        $programacion->update($datos);

        return redirect()->route('panel.programaciones.index')->with('exito', 'Programación actualizada correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Programacion $programacion): RedirectResponse
    {
        if ($programacion->recorridos()->exists()) {
            return back()->with('error', 'No se puede eliminar una programación que tiene recorridos registrados.');
        }

        $programacion->delete();

        return redirect()->route('panel.programaciones.index')->with('exito', 'Programación eliminada correctamente.');
    }

    /**
     * Valida los datos y la unicidad compuesta.
     *
     * @return array<string, mixed>
     */
    private function validar(Request $request, ?Programacion $programacion = null): array
    {
        $reglas = [
            'zona_id' => ['required', 'exists:distritos,id'],
            'vehiculo_id' => ['required', 'exists:vehicle,id'],
            'conductor_id' => ['required', 'exists:personal,id'],
            'ayudante_id' => ['nullable', 'exists:personal,id', 'different:conductor_id'],
            'turno_id' => ['required', 'exists:turnos,id'],
            'dias_semana' => ['required', 'string', 'max:20'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_termino' => ['required', 'date', 'after_or_equal:fecha_inicio'],
        ];

        $validador = Validator::make($request->all(), $reglas, [
            'ayudante_id.different' => 'El ayudante no puede ser la misma persona que el conductor.',
            'fecha_termino.after_or_equal' => 'La fecha de término debe ser igual o posterior a la fecha de inicio.',
        ]);

        $validador->after(function ($validador) use ($request, $programacion) {
            $turnoId = $request->input('turno_id');
            $fechaInicio = $request->input('fecha_inicio');
            $vehiculoId = $request->input('vehiculo_id');
            $conductorId = $request->input('conductor_id');
            $ayudanteId = $request->input('ayudante_id');

            if (! $turnoId || ! $fechaInicio) {
                return;
            }

            $fechaTermino = $request->input('fecha_termino');
            if ($fechaTermino && ! $validador->errors()->hasAny(['fecha_inicio', 'fecha_termino'])) {
                foreach (['conductor_id' => 'conductor', 'ayudante_id' => 'ayudante'] as $campo => $rol) {
                    $personalId = $request->input($campo);

                    if ($personalId && ! Personal::whereKey($personalId)->conContratoVigente($fechaInicio, $fechaTermino)->exists()) {
                        $validador->errors()->add($campo, "El {$rol} no tiene un contrato vigente durante todo el periodo de la programación.");
                    }

                    if ($personalId && ! Personal::whereKey($personalId)->sinVacacionesEn($fechaInicio, $fechaTermino)->exists()) {
                        $validador->errors()->add($campo, "El {$rol} tiene vacaciones dentro del periodo de la programación.");
                    }
                }
            }

            // 1. Un mismo vehículo no puede estar en el mismo turno y fecha
            if ($vehiculoId) {
                $vehiculoOcupado = Programacion::where('turno_id', $turnoId)
                    ->where('fecha_inicio', $fechaInicio)
                    ->where('vehiculo_id', $vehiculoId)
                    ->when($programacion, fn ($q) => $q->where('id', '!=', $programacion->id))
                    ->exists();

                if ($vehiculoOcupado) {
                    $validador->errors()->add('vehiculo_id', 'Este vehículo ya está asignado a otra programación en el mismo turno y fecha.');
                }
            }

            // 2. Un mismo conductor no puede estar en el mismo turno y fecha (como conductor o ayudante)
            if ($conductorId) {
                $conductorOcupado = Programacion::where('turno_id', $turnoId)
                    ->where('fecha_inicio', $fechaInicio)
                    ->where(function ($q) use ($conductorId) {
                        $q->where('conductor_id', $conductorId)
                            ->orWhere('ayudante_id', $conductorId);
                    })
                    ->when($programacion, fn ($q) => $q->where('id', '!=', $programacion->id))
                    ->exists();

                if ($conductorOcupado) {
                    $validador->errors()->add('conductor_id', 'El conductor seleccionado ya tiene una asignación en este turno y fecha.');
                }
            }

            // 3. Un mismo ayudante no puede estar en el mismo turno y fecha
            if ($ayudanteId) {
                $ayudanteOcupado = Programacion::where('turno_id', $turnoId)
                    ->where('fecha_inicio', $fechaInicio)
                    ->where(function ($q) use ($ayudanteId) {
                        $q->where('conductor_id', $ayudanteId)
                            ->orWhere('ayudante_id', $ayudanteId);
                    })
                    ->when($programacion, fn ($q) => $q->where('id', '!=', $programacion->id))
                    ->exists();

                if ($ayudanteOcupado) {
                    $validador->errors()->add('ayudante_id', 'El ayudante seleccionado ya tiene una asignación en este turno y fecha.');
                }
            }
        });

        return $validador->validate();
    }
}
