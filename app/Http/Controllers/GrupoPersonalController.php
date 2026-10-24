<?php

namespace App\Http\Controllers;

use App\Models\GrupoPersonal;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Turno;
use App\Models\Vehiculo;
use App\Models\Zona;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GrupoPersonalController extends Controller
{
    /**
     * Listado paginado con búsqueda por nombre del grupo, zona, vehículo o conductor.
     */
    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q'));

        $grupos = GrupoPersonal::with(['turno', 'zona', 'vehiculo', 'conductor', 'ayudantes'])
            ->when($busqueda !== '', fn ($consulta) => $consulta->where(function ($filtro) use ($busqueda) {
                $filtro->where('nombre', 'like', "%{$busqueda}%")
                    ->orWhereRelation('zona', 'nombre', 'like', "%{$busqueda}%")
                    ->orWhereRelation('vehiculo', 'placa', 'like', "%{$busqueda}%")
                    ->orWhereHas('conductor', fn ($conductor) => $conductor->buscar($busqueda));
            }))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        // Cada lista ofrece lo disponible, más lo que ya usan los grupos de la página, para que al
        // editar no desaparezca un recurso que se desactivó después.
        $ayudantesEnUso = $grupos->flatMap(fn (GrupoPersonal $grupo) => $grupo->ayudantes->pluck('id'));

        return view('panel.grupos.Index', [
            'grupos' => $grupos,
            'busqueda' => $busqueda,
            'turnos' => Turno::orderBy('hora_inicio')->get(),
            'zonas' => Zona::where('estado', true)->orWhereIn('id', $grupos->pluck('zona_id'))->orderBy('nombre')->get(),
            'vehiculos' => Vehiculo::with('modelo')->where('estado', true)->orWhereIn('id', $grupos->pluck('vehiculo_id'))->orderBy('placa')->get(),
            'conductores' => $this->personalDeFuncion('Conductor', $grupos->pluck('conductor_id')),
            'ayudantes' => $this->personalDeFuncion('Ayudante', $ayudantesEnUso),
            'dias' => Programacion::DIAS_SEMANA,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);
        $ayudantes = $datos['ayudantes'];
        unset($datos['ayudantes']);

        DB::transaction(function () use ($datos, $ayudantes) {
            GrupoPersonal::create($datos)->ayudantes()->sync($ayudantes);
        });

        return redirect()->route('panel.grupos-personal.index')->with('exito', 'Grupo de personal registrado correctamente.');
    }

    public function update(Request $request, GrupoPersonal $grupoPersonal): RedirectResponse
    {
        $datos = $this->validar($request, $grupoPersonal);
        $ayudantes = $datos['ayudantes'];
        unset($datos['ayudantes']);

        DB::transaction(function () use ($grupoPersonal, $datos, $ayudantes) {
            $grupoPersonal->update($datos);
            $grupoPersonal->ayudantes()->sync($ayudantes);
        });

        return redirect()->route('panel.grupos-personal.index')->with('exito', 'Grupo de personal actualizado correctamente.');
    }

    public function destroy(GrupoPersonal $grupoPersonal): RedirectResponse
    {
        $grupoPersonal->delete();

        return redirect()->route('panel.grupos-personal.index')->with('exito', 'Grupo de personal eliminado correctamente.');
    }

    /**
     * Personal activo con la función indicada, ordenado por nombre.
     *
     * @param  iterable<int, int>  $idsEnUso
     * @return Collection<int, Personal>
     */
    private function personalDeFuncion(string $funcion, iterable $idsEnUso): Collection
    {
        return Personal::whereHas('funcion', fn ($consulta) => $consulta->where('nombre', $funcion))
            ->where(fn ($consulta) => $consulta->where('activo', true)->orWhereIn('id', collect($idsEnUso)->all()))
            ->ordenado()
            ->get();
    }

    /**
     * Reglas del grupo: datos obligatorios, función de cada persona, vehículo activo con capacidad
     * suficiente y zona activa. Al editar se acepta lo que el grupo ya usaba aunque se haya desactivado.
     *
     * @return array<string, mixed>
     */
    private function validar(Request $request, ?GrupoPersonal $grupo = null): array
    {
        $validador = Validator::make($request->all(), [
            'nombre' => ['required', 'string', 'min:3', 'max:100', Rule::unique('grupos_personal', 'nombre')->ignore($grupo?->id)],
            'turno_id' => ['required', 'exists:turnos,id'],
            'zona_id' => ['required', 'exists:zonas,id'],
            'vehiculo_id' => ['required', 'exists:vehicle,id'],
            'conductor_id' => ['required', 'exists:personal,id'],
            'ayudantes' => ['required', 'array', 'min:1'],
            'ayudantes.*' => ['required', 'distinct', 'exists:personal,id'],
            'dias_semana' => ['required', 'array', 'min:1'],
            'dias_semana.*' => ['required', Rule::in(Programacion::DIAS_SEMANA), 'distinct'],
        ], [
            'ayudantes.required' => 'Debe asignar al menos un ayudante al grupo.',
            'ayudantes.min' => 'Debe asignar al menos un ayudante al grupo.',
            'ayudantes.*.distinct' => 'No puede seleccionar al mismo ayudante más de una vez.',
            'dias_semana.required' => 'Debe seleccionar al menos un día de la semana.',
            'dias_semana.min' => 'Debe seleccionar al menos un día de la semana.',
        ]);

        $validador->after(function ($validador) use ($request, $grupo) {
            if ($validador->errors()->isNotEmpty()) {
                return;
            }

            $conductorId = (int) $request->input('conductor_id');
            $ayudantes = array_map('intval', (array) $request->input('ayudantes'));

            $conductorActual = $grupo?->conductor_id;

            if (! $this->personalActivoConFuncion($conductorId, 'Conductor', $conductorActual)) {
                $validador->errors()->add('conductor_id', 'El conductor debe estar activo y tener la función de Conductor.');
            }

            foreach ($ayudantes as $ayudanteId) {
                $tolerado = $grupo?->ayudantes->contains('id', $ayudanteId) ? $ayudanteId : null;

                if (! $this->personalActivoConFuncion($ayudanteId, 'Ayudante', $tolerado)) {
                    $validador->errors()->add('ayudantes', 'Todos los ayudantes deben estar activos y tener la función de Ayudante.');
                    break;
                }
            }

            if (in_array($conductorId, $ayudantes, true)) {
                $validador->errors()->add('ayudantes', 'El conductor no puede ser también ayudante.');
            }

            $vehiculo = Vehiculo::findOrFail($request->input('vehiculo_id'));

            if (! $vehiculo->estado && $grupo?->vehiculo_id !== $vehiculo->id) {
                $validador->errors()->add('vehiculo_id', 'El vehículo seleccionado está inactivo.');
            }

            $personas = count($ayudantes) + 1;

            if ($personas > $vehiculo->capacidad_ocupantes) {
                $validador->errors()->add('ayudantes', "El vehículo solo admite {$vehiculo->capacidad_ocupantes} personas (conductor incluido) y el grupo tiene {$personas}.");
            }

            $zona = Zona::findOrFail($request->input('zona_id'));

            if (! $zona->estado && $grupo?->zona_id !== $zona->id) {
                $validador->errors()->add('zona_id', 'La zona seleccionada está inactiva.');
            }
        });

        return $validador->validate();
    }

    /**
     * Si la persona tiene la función y está activa. Se tolera inactiva solo si es la que el grupo ya tenía.
     */
    private function personalActivoConFuncion(int $personalId, string $funcion, ?int $tolerarInactivoId): bool
    {
        return Personal::whereKey($personalId)
            ->whereHas('funcion', fn ($consulta) => $consulta->where('nombre', $funcion))
            ->when($tolerarInactivoId !== $personalId, fn ($consulta) => $consulta->where('activo', true))
            ->exists();
    }
}
