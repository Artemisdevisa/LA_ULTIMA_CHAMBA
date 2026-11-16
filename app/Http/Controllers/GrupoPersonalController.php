<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\GrupoPersonal;
use App\Models\MotivoCambio;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Turno;
use App\Models\Vacacion;
use App\Models\Vehiculo;
use App\Models\Zona;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GrupoPersonalController extends Controller
{
    use RespondeTabla;

    /**
     * Listado para DataTables: la página carga vacía y la tabla pide los datos en JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        $grupos = GrupoPersonal::with(['turno', 'zona', 'vehiculo', 'conductor', 'ayudantes'])->latest('id')->get();

        if ($request->expectsJson()) {
            return response()->json(['data' => $grupos->map(fn (GrupoPersonal $grupo): array => $this->filaParaTabla($grupo))]);
        }

        // Zonas y vehículos: lo disponible, más lo que ya usan los grupos, para que al editar no
        // desaparezca un recurso que se desactivó después.
        return view('panel.grupos.Index', [
            'turnos' => Turno::orderBy('hora_inicio')->get(),
            'zonas' => Zona::with('distrito')->where('estado', true)->orWhereIn('id', $grupos->pluck('zona_id'))->orderBy('nombre')->get(),
            'vehiculos' => Vehiculo::with('modelo')->where('estado', true)->orWhereIn('id', $grupos->pluck('vehiculo_id'))->orderBy('placa')->get(),
            'dias' => Programacion::DIAS_SEMANA,
            'motivos' => MotivoCambio::where('activo', true)->orderBy('nombre')->get(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function filaParaTabla(GrupoPersonal $grupo): array
    {
        return [
            'id' => $grupo->id,
            'nombre' => $grupo->nombre,
            'turno_id' => $grupo->turno_id,
            'zona_id' => $grupo->zona_id,
            'vehiculo_id' => $grupo->vehiculo_id,
            'conductor_id' => $grupo->conductor_id,
            'dias_semana' => $grupo->dias_semana,
            'ayudantes' => $grupo->ayudantes->pluck('id')->all(),
            'turno' => $grupo->turno->nombre,
            'turno_horario' => substr($grupo->turno->hora_inicio, 0, 5).'-'.substr($grupo->turno->hora_fin, 0, 5),
            'zona' => $grupo->zona->nombre.($grupo->zona->estado ? '' : ' (inactiva)'),
            'vehiculo' => $grupo->vehiculo->placa.($grupo->vehiculo->estado ? '' : ' (inactivo)'),
            'conductor' => $this->nombreConAviso($grupo->conductor),
            'ayudantes_nombres' => $grupo->ayudantes->map(fn (Personal $ayudante) => $this->nombreConAviso($ayudante))->all(),
            'dias_texto' => implode(' ', (array) $grupo->dias_semana),
            // Para el detalle del botón "ojo"
            'turno_texto' => $grupo->turno->nombre.' ('.substr($grupo->turno->hora_inicio, 0, 5).' - '.substr($grupo->turno->hora_fin, 0, 5).')',
            'dias_detalle' => implode(', ', (array) $grupo->dias_semana),
            'estado_texto' => $grupo->activo ? 'Activo' : 'Inactivo',
            'creado_texto' => $grupo->created_at?->format('d/m/Y H:i') ?? '—',
            'ayudantes_lista' => $grupo->ayudantes->map(fn (Personal $ayudante) => ['nombre' => $this->nombreConAviso($ayudante), 'dni' => $ayudante->dni])->all(),
            'conductor_dni' => $grupo->conductor->dni,
            'estado' => (bool) $grupo->activo,
            'creado' => [
                'mostrar' => ($grupo->created_at?->format('d/m/Y') ?? '—').' '.($grupo->created_at?->format('H:i') ?? ''),
                'ordenar' => $grupo->created_at?->getTimestamp() ?? 0,
            ],
            'actualizar_url' => route('panel.grupos-personal.update', $grupo),
            'eliminar_url' => route('panel.grupos-personal.destroy', $grupo),
            'estado_url' => route('panel.grupos-personal.estado', $grupo),
            'historial_url' => route('panel.grupos-personal.historial', $grupo),
        ];
    }

    /**
     * Nombre de la persona, avisando si la eliminaron o desactivaron después de ponerla en el grupo:
     * así se ve en el listado qué grupos hay que corregir antes de programar.
     */
    private function nombreConAviso(Personal $persona): string
    {
        if ($persona->trashed()) {
            return $persona->nombre_legible.' (eliminado)';
        }

        return $persona->activo ? $persona->nombre_legible : $persona->nombre_legible.' (inactivo)';
    }

    /**
     * Conductores y ayudantes que se pueden elegir para un turno y unos días: activos, con contrato vigente
     * y que no estén ya en otro grupo del mismo turno con algún día en común. Al editar, a los que ya son del
     * grupo no se les vuelve a exigir el contrato, pero sí estar activos. Quien está de vacaciones hoy aparece
     * bloqueado (salvo que ya sea del grupo), y a cada persona se le adjunta el aviso de sus próximas vacaciones
     * aprobadas. También dice qué vehículos ya usa otro grupo en ese turno y esos días, para marcarlos.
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
        $vacaciones = $this->proximasVacaciones();
        $hoy = today()->toDateString();

        $listar = fn (string $funcion) => Personal::whereHas('funcion', fn ($consulta) => $consulta->where('nombre', $funcion))
            ->where('activo', true)
            ->where(fn ($consulta) => $consulta
                ->conContratoVigente($hoy)
                ->orWhereIn('id', $actuales))
            ->ordenado()
            ->get()
            ->reject(fn (Personal $persona) => isset($ocupados[$persona->id]))
            ->map(fn (Personal $persona) => [
                'id' => $persona->id,
                'nombre' => $persona->nombre_legible,
                'dni' => $persona->dni,
                'vacaciones' => $this->textoDeVacaciones($vacaciones->get($persona->id)),
                // Se muestra en la lista pero no se puede elegir (salvo que ya sea del grupo)
                'bloqueado' => $this->estaDeVacacionesHoy($vacaciones->get($persona->id)) && ! in_array($persona->id, $actuales, true),
            ])
            ->values();

        $cruzan = $this->gruposQueCruzan((int) $datos['turno_id'], $datos['dias'], $grupo?->id);

        return response()->json([
            'conductores' => $listar('Conductor'),
            'ayudantes' => $listar('Ayudante'),
            'vehiculos_ocupados' => $cruzan->mapWithKeys(fn (GrupoPersonal $otro) => [$otro->vehiculo_id => $otro->nombre]),
            'zonas_ocupadas' => $cruzan->mapWithKeys(fn (GrupoPersonal $otro) => [$otro->zona_id => $otro->nombre]),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $this->validar($request);
        $ayudantes = $datos['ayudantes'];
        unset($datos['ayudantes']);

        DB::transaction(function () use ($datos, $ayudantes) {
            $grupo = GrupoPersonal::create($datos);
            $grupo->ayudantes()->sync($ayudantes);
            $grupo->registrarHistorial('creado', null, Programacion::diferencias([], $grupo->resumenParaHistorial()));
        });

        return $this->responderPanel($request, 'Grupo de personal registrado correctamente.', 'panel.grupos-personal.index', 201);
    }

    public function update(Request $request, GrupoPersonal $grupoPersonal): RedirectResponse|JsonResponse
    {
        $motivo = $request->validate([
            'motivo' => ['nullable', 'string', Rule::exists('motivos_cambio', 'nombre')->where('activo', true)],
            'motivo_detalle' => ['nullable', 'string', 'max:200'],
        ], [
            'motivo.exists' => 'El motivo elegido no existe o está desactivado en el catálogo de motivos.',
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

        return $this->responderPanel($request, 'Grupo de personal actualizado correctamente.', 'panel.grupos-personal.index');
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

                return $this->responderPanel($request, $mensaje, null, 422);
            }

            $dias = (array) $grupoPersonal->dias_semana;
            $grupoDelVehiculo = $this->otroGrupoQueUsa('vehiculo_id', $grupoPersonal->vehiculo_id, $grupoPersonal->turno_id, $dias, $grupoPersonal->id);
            $grupoDeLaZona = $this->otroGrupoQueUsa('zona_id', $grupoPersonal->zona_id, $grupoPersonal->turno_id, $dias, $grupoPersonal->id);

            if ($grupoDelVehiculo) {
                $mensaje = "No se puede activar: el vehículo {$grupoPersonal->vehiculo->placa} ya está en el grupo activo «{$grupoDelVehiculo}» del mismo turno con días en común.";

                return $this->responderPanel($request, $mensaje, null, 422);
            }

            if ($grupoDeLaZona) {
                $mensaje = "No se puede activar: la zona {$grupoPersonal->zona->nombre} ya la atiende el grupo activo «{$grupoDeLaZona}» en el mismo turno con días en común.";

                return $this->responderPanel($request, $mensaje, null, 422);
            }
        }

        $grupoPersonal->update(['activo' => ! $grupoPersonal->activo]);
        $grupoPersonal->registrarHistorial($grupoPersonal->activo ? 'activado' : 'desactivado');

        $mensaje = $grupoPersonal->activo ? 'Grupo activado correctamente.' : 'Grupo desactivado correctamente.';

        return $request->expectsJson()
            ? response()->json(['message' => $mensaje, 'activo' => $grupoPersonal->activo])
            : $this->responderPanel($request, $mensaje);
    }

    /**
     * Elimina el grupo solo si nunca generó programaciones: si las tiene, borrarlo se llevaría su
     * historial de cambios y las programaciones perderían de qué grupo salieron. Se puede desactivar.
     */
    public function destroy(Request $request, GrupoPersonal $grupoPersonal): RedirectResponse|JsonResponse
    {
        if ($grupoPersonal->programaciones()->exists()) {
            return $this->responderPanel($request, 'No se puede eliminar: el grupo ya generó programaciones. Puedes desactivarlo.', 'panel.grupos-personal.index', 422);
        }

        $grupoPersonal->delete();

        return $this->responderPanel($request, 'Grupo de personal eliminado correctamente.', 'panel.grupos-personal.index');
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
     * Otros grupos activos del mismo turno que trabajan algún día en común con esos días.
     *
     * @param  array<int, string>  $dias
     * @return Collection<int, GrupoPersonal>
     */
    private function gruposQueCruzan(int $turnoId, array $dias, ?int $grupoId): Collection
    {
        return GrupoPersonal::where('activo', true)
            ->where('turno_id', $turnoId)
            ->when($grupoId, fn ($consulta) => $consulta->where('id', '!=', $grupoId))
            ->get()
            ->filter(fn (GrupoPersonal $otro) => array_intersect((array) $otro->dias_semana, $dias) !== [])
            ->values();
    }

    /**
     * Nombre del otro grupo que ya usa ese vehículo o esa zona ($campo: vehiculo_id o zona_id) en el mismo
     * turno con algún día en común, o null. Un camión no puede estar en dos sitios, y cada zona lleva un
     * solo equipo por turno.
     *
     * @param  array<int, string>  $dias
     */
    private function otroGrupoQueUsa(string $campo, int $id, int $turnoId, array $dias, ?int $grupoId): ?string
    {
        return $this->gruposQueCruzan($turnoId, $dias, $grupoId)->firstWhere($campo, $id)?->nombre;
    }

    /**
     * Reglas del grupo: datos obligatorios, función de cada persona, vehículo activo con capacidad
     * suficiente y zona activa. Al editar se acepta la zona o el vehículo que el grupo ya usaba aunque se
     * hayan desactivado; el personal, en cambio, siempre debe estar activo.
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

            if (! $this->personalActivoConFuncion($conductorId, 'Conductor')) {
                $validador->errors()->add('conductor_id', 'El conductor debe estar activo y tener la función de Conductor.');
            }

            foreach ($ayudantes as $ayudanteId) {
                if (! $this->personalActivoConFuncion($ayudanteId, 'Ayudante')) {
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
            $vacaciones = $this->proximasVacaciones();

            foreach (([$conductorId => 'conductor_id'] + array_fill_keys($ayudantes, 'ayudantes')) as $personalId => $campo) {
                $persona = Personal::find($personalId);
                $esNuevo = ! in_array($personalId, $actuales, true);

                if (isset($ocupados[$personalId])) {
                    $validador->errors()->add($campo, "{$persona->nombre_legible} ya está en el grupo «{$ocupados[$personalId]}» (mismo turno y algún día en común).");
                } elseif ($esNuevo && ! Personal::conContratoVigente(now()->toDateString())->whereKey($personalId)->exists()) {
                    $validador->errors()->add($campo, "{$persona->nombre_legible} no tiene contrato vigente.");
                } elseif ($esNuevo && $this->estaDeVacacionesHoy($vacaciones->get($personalId))) {
                    // A quien ya era del grupo no se le bloquea: el reemplazo de esos días se hace en la programación
                    $validador->errors()->add($campo, "{$persona->nombre_legible} está de vacaciones hasta el {$vacaciones->get($personalId)->fecha_fin->format('d/m/Y')}: no se puede agregar al grupo.");
                }
            }

            $vehiculo = Vehiculo::findOrFail($request->input('vehiculo_id'));

            if (! $vehiculo->estado && $grupo?->vehiculo_id !== $vehiculo->id) {
                $validador->errors()->add('vehiculo_id', 'El vehículo seleccionado está inactivo.');
            }

            // Un camión no puede estar en dos grupos del mismo turno que trabajen algún día en común
            $grupoDelVehiculo = $this->otroGrupoQueUsa('vehiculo_id', $vehiculo->id, (int) $request->input('turno_id'), (array) $request->input('dias_semana'), $grupo?->id);

            if ($grupoDelVehiculo) {
                $validador->errors()->add('vehiculo_id', "El vehículo {$vehiculo->placa} ya está en el grupo «{$grupoDelVehiculo}» (mismo turno y algún día en común).");
            }

            $personas = count($ayudantes) + 1;

            if ($personas > $vehiculo->capacidad_ocupantes) {
                $validador->errors()->add('ayudantes', "El vehículo solo admite {$vehiculo->capacidad_ocupantes} personas (conductor incluido) y el grupo tiene {$personas}.");
            }

            $zona = Zona::findOrFail($request->input('zona_id'));

            if (! $zona->estado && $grupo?->zona_id !== $zona->id) {
                $validador->errors()->add('zona_id', 'La zona seleccionada está inactiva.');
            }

            // Cada zona la atiende un solo grupo por turno en un mismo día
            $grupoDeLaZona = $this->otroGrupoQueUsa('zona_id', $zona->id, (int) $request->input('turno_id'), (array) $request->input('dias_semana'), $grupo?->id);

            if ($grupoDeLaZona) {
                $validador->errors()->add('zona_id', "La zona {$zona->nombre} ya la atiende el grupo «{$grupoDeLaZona}» (mismo turno y algún día en común).");
            }
        });

        return $validador->validate();
    }

    /**
     * Las próximas vacaciones aprobadas de cada persona (las que están en curso o aún no empiezan): id de persona => vacación.
     *
     * @return Collection<int, Vacacion>
     */
    private function proximasVacaciones(): Collection
    {
        return Vacacion::aprobadas()
            ->where('fecha_fin', '>=', today()->toDateString())
            ->orderBy('fecha_inicio')
            ->get()
            ->groupBy('personal_id')
            ->map(fn (Collection $deLaPersona) => $deLaPersona->first());
    }

    private function estaDeVacacionesHoy(?Vacacion $vacacion): bool
    {
        return $vacacion !== null && $vacacion->fecha_inicio->lte(today());
    }

    /**
     * "De vacaciones hasta el 11/12/2026" o "Vacaciones aprobadas del 07/12/2026 al 11/12/2026", o null si no tiene.
     */
    private function textoDeVacaciones(?Vacacion $vacacion): ?string
    {
        if (! $vacacion) {
            return null;
        }

        return $this->estaDeVacacionesHoy($vacacion)
            ? 'De vacaciones hasta el '.$vacacion->fecha_fin->format('d/m/Y')
            : 'Vacaciones aprobadas del '.$vacacion->fecha_inicio->format('d/m/Y').' al '.$vacacion->fecha_fin->format('d/m/Y');
    }

    /**
     * Si la persona tiene la función y está activa. Aunque ya fuera del grupo, si la desactivaron hay que cambiarla.
     */
    private function personalActivoConFuncion(int $personalId, string $funcion): bool
    {
        return Personal::whereKey($personalId)
            ->whereHas('funcion', fn ($consulta) => $consulta->where('nombre', $funcion))
            ->where('activo', true)
            ->exists();
    }
}
