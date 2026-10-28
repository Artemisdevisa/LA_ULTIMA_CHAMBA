<?php

namespace App\Http\Controllers;

use App\Models\GrupoPersonal;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Turno;
use App\Models\Vehiculo;
use App\Models\Zona;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

        // Zonas y vehículos: lo disponible, más lo que ya usan los grupos de la página, para que al
        // editar no desaparezca un recurso que se desactivó después.
        return view('panel.grupos.Index', [
            'grupos' => $grupos,
            'busqueda' => $busqueda,
            'turnos' => Turno::orderBy('hora_inicio')->get(),
            'zonas' => Zona::where('estado', true)->orWhereIn('id', $grupos->pluck('zona_id'))->orderBy('nombre')->get(),
            'vehiculos' => Vehiculo::with('modelo')->where('estado', true)->orWhereIn('id', $grupos->pluck('vehiculo_id'))->orderBy('placa')->get(),
            'dias' => Programacion::DIAS_SEMANA,
        ]);
    }

    /**
     * Conductores y ayudantes que se pueden elegir para un turno y unos días: activos, con contrato vigente
     * y que no estén ya en otro grupo del mismo turno con algún día en común. Al editar, los que ya son del
     * grupo siguen apareciendo.
     */
    public function disponibles(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'turno_id' => ['required', 'exists:turnos,id'],
            'dias' => ['required', 'array', 'min:1'],
            'dias.*' => ['required', Rule::in(Programacion::DIAS_SEMANA)],
            'grupo_id' => ['nullable', 'integer'],
        ]);

        $grupo = isset($datos['grupo_id']) ? GrupoPersonal::with('ayudantes:id')->find($datos['grupo_id']) : null;
        $ocupados = $this->ocupadosEnOtrosGrupos((int) $datos['turno_id'], $datos['dias'], $grupo?->id);
        $actuales = $grupo ? [$grupo->conductor_id, ...$grupo->ayudantes->pluck('id')->all()] : [];

        $listar = fn (string $funcion) => Personal::whereHas('funcion', fn ($consulta) => $consulta->where('nombre', $funcion))
            ->where(fn ($consulta) => $consulta
                ->where(fn ($disponible) => $disponible->where('activo', true)->conContratoVigente(now()->toDateString()))
                ->orWhereIn('id', $actuales))
            ->ordenado()
            ->get()
            ->reject(fn (Personal $persona) => isset($ocupados[$persona->id]))
            ->map(fn (Personal $persona) => [
                'id' => $persona->id,
                'nombre' => $persona->nombre_legible,
                'dni' => $persona->dni,
            ])
            ->values();

        return response()->json([
            'conductores' => $listar('Conductor'),
            'ayudantes' => $listar('Ayudante'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);
        $ayudantes = $datos['ayudantes'];
        unset($datos['ayudantes']);

        DB::transaction(function () use ($datos, $ayudantes) {
            $grupo = GrupoPersonal::create($datos);
            $grupo->ayudantes()->sync($ayudantes);
            $grupo->registrarHistorial('creado', null, Programacion::diferencias([], $grupo->resumenParaHistorial()));
        });

        return redirect()->route('panel.grupos-personal.index')->with('exito', 'Grupo de personal registrado correctamente.');
    }

    public function update(Request $request, GrupoPersonal $grupoPersonal): RedirectResponse
    {
        $motivo = $request->validate([
            'motivo' => ['nullable', Rule::in(GrupoPersonal::MOTIVOS_DE_CAMBIO)],
            'motivo_detalle' => ['nullable', 'string', 'max:200', 'required_if:motivo,Otro'],
        ], [
            'motivo.in' => 'El motivo elegido no es válido.',
            'motivo_detalle.required_if' => 'Describe el motivo cuando eliges «Otro».',
            'motivo_detalle.max' => 'El detalle del motivo no puede pasar de 200 caracteres.',
        ]);

        $datos = $this->validar($request, $grupoPersonal);
        $ayudantes = $datos['ayudantes'];
        unset($datos['ayudantes']);

        DB::transaction(function () use ($grupoPersonal, $datos, $ayudantes, $motivo) {
            $antes = $grupoPersonal->resumenParaHistorial();

            $grupoPersonal->update($datos);
            $grupoPersonal->ayudantes()->sync($ayudantes);

            // Solo queda registro si de verdad cambió algo (turno, vehículo, personal...), y entonces el motivo es obligatorio
            $cambios = Programacion::diferencias($antes, $grupoPersonal->resumenParaHistorial());

            if ($cambios === []) {
                return;
            }

            if (empty($motivo['motivo'])) {
                // Se lanza dentro de la transacción para que el cambio no se guarde
                throw ValidationException::withMessages([
                    'motivo' => 'Indica el motivo del cambio ('.implode(', ', array_keys($cambios)).').',
                ]);
            }

            $detalle = 'Motivo: '.$motivo['motivo'].(empty($motivo['motivo_detalle']) ? '' : ' — '.$motivo['motivo_detalle']);
            $grupoPersonal->registrarHistorial('modificado', $detalle, $cambios);
        });

        return redirect()->route('panel.grupos-personal.index')->with('exito', 'Grupo de personal actualizado correctamente.');
    }

    /**
     * Historial de cambios del grupo, del más reciente al más antiguo.
     */
    public function historial(GrupoPersonal $grupoPersonal): JsonResponse
    {
        // MySQL guarda el JSON con las claves reordenadas: se muestran en el orden del formulario
        $orden = array_keys($grupoPersonal->resumenParaHistorial());

        return response()->json($grupoPersonal->historial->map(fn ($registro) => [
            'accion' => $registro->accion,
            'detalle' => $registro->detalle,
            'usuario' => $registro->usuario_nombre ?? 'Sistema',
            'fecha' => $registro->created_at->format('d/m/Y H:i'),
            'cambios' => collect($registro->cambios ?? [])->sortBy(fn ($cambio, $campo) => array_search($campo, $orden, true))->map(fn ($cambio, $campo) => [
                'campo' => $campo,
                'antes' => $cambio['antes'],
                'despues' => $cambio['despues'],
            ])->values(),
        ])->values());
    }

    /**
     * Activa o desactiva el grupo. Al activarlo se comprueba que su personal no esté ya en otro grupo activo
     * del mismo turno con algún día en común (mientras estuvo inactivo, esa gente pudo quedar en otro grupo).
     */
    public function cambiarEstado(Request $request, GrupoPersonal $grupoPersonal): RedirectResponse|JsonResponse
    {
        if (! $grupoPersonal->activo) {
            $ocupados = $this->ocupadosEnOtrosGrupos($grupoPersonal->turno_id, (array) $grupoPersonal->dias_semana, $grupoPersonal->id);
            $miembros = [$grupoPersonal->conductor_id, ...$grupoPersonal->ayudantes()->pluck('personal.id')->all()];
            $enConflicto = array_values(array_filter($miembros, fn (int $id) => isset($ocupados[$id])));

            if ($enConflicto !== []) {
                $detalle = collect($enConflicto)->take(3)
                    ->map(fn (int $id) => Personal::withTrashed()->find($id)->nombre_legible.' (en «'.$ocupados[$id].'»)')
                    ->implode(', ');
                $mensaje = "No se puede activar: {$detalle} ya está en otro grupo activo del mismo turno con días en común.";

                return $request->wantsJson()
                    ? response()->json(['message' => $mensaje], 422)
                    : back()->with('error', $mensaje);
            }
        }

        $grupoPersonal->update(['activo' => ! $grupoPersonal->activo]);
        $grupoPersonal->registrarHistorial($grupoPersonal->activo ? 'activado' : 'desactivado');

        if ($request->wantsJson()) {
            return response()->json(['activo' => $grupoPersonal->activo]);
        }

        return back()->with('exito', $grupoPersonal->activo ? 'Grupo activado correctamente.' : 'Grupo desactivado correctamente.');
    }

    public function destroy(GrupoPersonal $grupoPersonal): RedirectResponse
    {
        $grupoPersonal->delete();

        return redirect()->route('panel.grupos-personal.index')->with('exito', 'Grupo de personal eliminado correctamente.');
    }

    /**
     * Quién ya está en otro grupo del mismo turno con algún día en común: id de persona => nombre de ese grupo.
     *
     * @param  array<int, string>  $dias
     * @return array<int, string>
     */
    private function ocupadosEnOtrosGrupos(int $turnoId, array $dias, ?int $grupoId): array
    {
        $ocupados = [];

        GrupoPersonal::with('ayudantes:id')
            ->where('activo', true)
            ->where('turno_id', $turnoId)
            ->when($grupoId, fn ($consulta) => $consulta->where('id', '!=', $grupoId))
            ->get()
            ->filter(fn (GrupoPersonal $otro) => array_intersect((array) $otro->dias_semana, $dias) !== [])
            ->each(function (GrupoPersonal $otro) use (&$ocupados) {
                foreach ([$otro->conductor_id, ...$otro->ayudantes->pluck('id')->all()] as $personalId) {
                    $ocupados[$personalId] ??= $otro->nombre;
                }
            });

        return $ocupados;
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

            // Disponibilidad para el turno y los días elegidos: sin otro grupo en común y con contrato vigente
            // (a quienes ya son del grupo no se les vuelve a exigir el contrato)
            $ocupados = $this->ocupadosEnOtrosGrupos((int) $request->input('turno_id'), (array) $request->input('dias_semana'), $grupo?->id);
            $actuales = $grupo ? [$grupo->conductor_id, ...$grupo->ayudantes->pluck('id')->all()] : [];

            foreach (([$conductorId => 'conductor_id'] + array_fill_keys($ayudantes, 'ayudantes')) as $personalId => $campo) {
                $persona = Personal::find($personalId);

                if (isset($ocupados[$personalId])) {
                    $validador->errors()->add($campo, "{$persona->nombre_legible} ya está en el grupo «{$ocupados[$personalId]}» (mismo turno y algún día en común).");
                } elseif (! in_array($personalId, $actuales, true) && ! Personal::conContratoVigente(now()->toDateString())->whereKey($personalId)->exists()) {
                    $validador->errors()->add($campo, "{$persona->nombre_legible} no tiene contrato vigente.");
                }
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
