<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Http\Controllers\Concerns\ValidaInicioDeRecorrido;
use App\Models\Asistencia;
use App\Models\Feriado;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Recorrido;
use App\Models\Zona;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RecorridoController extends Controller
{
    use RespondeTabla;
    use ValidaInicioDeRecorrido;

    /** Cuántos recorridos realizados se muestran como máximo en el historial (por rango de fechas). */
    private const MAXIMO_EN_HISTORIAL = 1000;

    /**
     * Muestra las rutas pendientes de hoy y los recorridos en curso.
     */
    public function index(Request $request): View|JsonResponse
    {
        $hoy = $request->query('fecha', now()->toDateString());
        $feriadoHoy = Feriado::activos()->whereDate('fecha', $hoy)->first();

        // Programaciones vigentes para HOY que aún no han iniciado su recorrido (ninguna si es feriado)
        $programacionesPendientes = Programacion::with(['vehiculo.modelo', 'conductor', 'ayudantes', 'turno', 'zona'])
            ->whereDate('fecha_inicio', '<=', $hoy)
            ->whereDate('fecha_termino', '>=', $hoy)
            ->where('estado', '!=', Programacion::ESTADO_FINALIZADA)
            ->when($feriadoHoy, fn ($consulta) => $consulta->whereRaw('1 = 0'))
            ->whereDoesntHave('recorridos', function ($consulta) use ($hoy) {
                $consulta->whereDate('fecha_ejecucion', $hoy)->where('estado', '!=', 'pendiente');
            })
            // Debe tener su día de hoy guardado (si se eliminó desde Programación, hoy no se recorre).
            // Una programación antigua sin días guardados se sigue mostrando como antes.
            ->where(fn ($consulta) => $consulta->doesntHave('recorridos')
                ->orWhereHas('recorridos', fn ($dias) => $dias->whereDate('fecha_ejecucion', $hoy)))
            ->orderByDesc('id')
            ->get();

        foreach ($programacionesPendientes as $prog) {
            $this->usarPersonalDelDia($prog, $hoy);
        }

        // Consulta cruzada con asistencias de hoy (para evitar N+1)
        $ayudanteIds = $programacionesPendientes->flatMap(fn ($p) => $p->ayudantes->pluck('id'));
        $personalIds = $programacionesPendientes->pluck('conductor_id')
            ->merge($ayudanteIds)
            ->filter()
            ->unique();

        $asistenciasHoy = Asistencia::whereIn('personal_id', $personalIds)
            ->whereDate('fecha', $hoy)
            ->entradasPresentes()
            ->pluck('estado', 'personal_id');

        foreach ($programacionesPendientes as $prog) {
            $prog->conductor_asistio = $prog->conductor_id && isset($asistenciasHoy[$prog->conductor_id]);
            $prog->ayudante_asistio = $prog->ayudantes->every(fn ($a) => isset($asistenciasHoy[$a->id]));
            foreach ($prog->ayudantes as $ayudante) {
                $ayudante->asistio_hoy = isset($asistenciasHoy[$ayudante->id]);
            }
            $todosLosAyudantesAsistieron = $prog->ayudantes->every(fn ($a) => $a->asistio_hoy);
            $prog->requiere_reten = (! $prog->conductor_asistio) || ! $todosLosAyudantesAsistieron;
        }

        // Recorridos de hoy (en curso o completados). Son pocos por día: DataTables los pagina en la vista
        $recorridosHoy = Recorrido::with([
            'turno',
            'vehiculo.modelo',
            'programacion.zona',
            'conductor',
            'ayudantes',
        ])
            ->whereDate('fecha_ejecucion', $hoy)
            ->where('estado', '!=', 'pendiente')
            ->orderByDesc('id')
            ->get();

        // Catálogos de retenes (personal con rol Conductor o Ayudante)
        $todosAsistenciasHoy = Asistencia::whereDate('fecha', $hoy)
            ->entradasPresentes()
            ->pluck('estado', 'personal_id');

        $conductoresReten = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Conductor'))
            ->ordenado()
            ->get()
            ->map(function ($personal) use ($todosAsistenciasHoy) {
                $personal->asistio_hoy = isset($todosAsistenciasHoy[$personal->id]);

                return $personal;
            });

        $ayudantesReten = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Ayudante'))
            ->ordenado()
            ->get()
            ->map(function ($personal) use ($todosAsistenciasHoy) {
                $personal->asistio_hoy = isset($todosAsistenciasHoy[$personal->id]);

                return $personal;
            });

        if ($request->expectsJson()) {
            return response()->json([
                'pendientes' => $programacionesPendientes->map(fn (Programacion $programacion): array => $this->filaPendiente($programacion))->values(),
                'recorridos' => $recorridosHoy->map(fn (Recorrido $recorrido): array => $this->filaDeHoy($recorrido))->values(),
                'retenes' => [
                    'conductores' => $conductoresReten->map(fn (Personal $persona): array => $this->filaReten($persona))->values(),
                    'ayudantes' => $ayudantesReten->map(fn (Personal $persona): array => $this->filaReten($persona))->values(),
                ],
            ]);
        }

        return view('panel.recorridos.Index', [
            'programacionesPendientes' => $programacionesPendientes,
            'recorridosHoy' => $recorridosHoy,
            'recorridosEnCurso' => $recorridosHoy,
            'retenesConductores' => $conductoresReten,
            'retenesAyudantes' => $ayudantesReten,
            'conductoresReten' => $conductoresReten,
            'ayudantesReten' => $ayudantesReten,
            'fechaHoy' => $hoy,
            'feriadoHoy' => $feriadoHoy,
        ]);
    }

    /**
     * API / Formulario para consultar asistencias y retenes al intentar iniciar una programación.
     */
    public function create(Request $request): View|JsonResponse|RedirectResponse
    {
        $programacionId = $request->query('programacion_id');
        $hoy = $request->query('fecha', now()->toDateString());

        $programacion = $programacionId
            ? Programacion::with(['vehiculo', 'conductor', 'ayudantes', 'turno', 'zona'])->find($programacionId)
            : null;

        if ($programacion) {
            $this->usarPersonalDelDia($programacion, $hoy);
        }

        $asistenciasHoy = Asistencia::whereDate('fecha', $hoy)
            ->entradasPresentes()
            ->pluck('estado', 'personal_id');

        $conductorAsistio = $programacion && $programacion->conductor_id && isset($asistenciasHoy[$programacion->conductor_id]);
        $ayudanteAsistio = $programacion && $programacion->ayudantes->every(fn ($a) => isset($asistenciasHoy[$a->id]));

        $ayudantesDeLaProgramacion = $programacion
            ? $programacion->ayudantes->map(fn ($a) => [
                'id' => $a->id,
                'nombre_completo' => $a->nombre_completo,
                'asistio' => isset($asistenciasHoy[$a->id]),
            ])
            : collect();

        $conductoresReten = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Conductor'))
            ->ordenado()
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'nombre_completo' => $p->nombre_completo,
                'asistio_hoy' => isset($asistenciasHoy[$p->id]),
            ]);

        $ayudantesReten = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Ayudante'))
            ->ordenado()
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'nombre_completo' => $p->nombre_completo,
                'asistio_hoy' => isset($asistenciasHoy[$p->id]),
            ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'programacion' => $programacion,
                'conductor_asistio' => $conductorAsistio,
                'ayudante_asistio' => $ayudanteAsistio,
                'ayudantes' => $ayudantesDeLaProgramacion,
                'retenes_conductores' => $conductoresReten,
                'retenes_ayudantes' => $ayudantesReten,
            ]);
        }

        return redirect()->route('panel.recorridos.index');
    }

    /**
     * Registra el inicio de un recorrido validando asistencias y exigiendo retén si faltó el titular.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $hoy = $request->input('fecha_ejecucion', now()->toDateString());

        $datos = $request->validate([
            'programacion_id' => ['required', 'exists:programaciones,id'],
            'conductor_sustituto_id' => ['nullable', 'exists:personal,id'],
            'conductor_id' => ['nullable', 'exists:personal,id'],
            'ayudantes_retenes' => ['nullable', 'array'],
            'ayudantes_retenes.*' => ['nullable', 'exists:personal,id'],
            'fecha_ejecucion' => ['nullable', 'date'],
        ]);

        $programacion = Programacion::with(['conductor', 'ayudantes', 'vehiculo', 'turno'])->findOrFail($datos['programacion_id']);
        $this->usarPersonalDelDia($programacion, $hoy);

        // 0. La programación debe aplicar a ese día, con vehículo en condiciones
        if ($errorDeProgramacion = $this->errorDeProgramacion($programacion, $hoy)) {
            return $this->rechazar($request, $errorDeProgramacion);
        }

        // 1. Validar que no exista ya un recorrido hoy para esta programación
        $yaExiste = Recorrido::where('programacion_id', $programacion->id)
            ->whereDate('fecha_ejecucion', $hoy)
            ->where('estado', '!=', 'pendiente')
            ->exists();

        if ($yaExiste) {
            return $this->rechazar($request, [
                'programacion_id' => 'Esta programación ya tiene un recorrido iniciado hoy.',
            ]);
        }

        // 2. Determinar conductor asignado y validar asistencia
        $conductorSustitutoId = $datos['conductor_sustituto_id'] ?? null;
        if (! $conductorSustitutoId && isset($datos['conductor_id']) && (int) $datos['conductor_id'] !== (int) $programacion->conductor_id) {
            $conductorSustitutoId = $datos['conductor_id'];
        }

        $conductorAsistio = $programacion->conductor_id && $this->asistioHoy($programacion->conductor_id, $hoy);

        if (! $conductorAsistio && ! $conductorSustitutoId) {
            return $this->rechazar($request, [
                'conductor_sustituto_id' => 'El conductor titular no marcó asistencia hoy. Debe asignar un retén obligatorio.',
                'conductor_id' => 'El conductor titular no marcó asistencia hoy. Debe asignar un retén obligatorio.',
            ]);
        }

        $conductorFinalId = $conductorSustitutoId ?: $programacion->conductor_id;

        if ($conductorSustitutoId) {
            $esConductor = Personal::where('id', $conductorSustitutoId)
                ->whereHas('funcion', fn ($q) => $q->where('nombre', 'Conductor'))
                ->exists();

            if (! $esConductor) {
                return $this->rechazar($request, [
                    'conductor_sustituto_id' => 'El personal seleccionado como retén debe tener la función de Conductor.',
                ]);
            }

            if (! $this->asistioHoy((int) $conductorSustitutoId, $hoy)) {
                return $this->rechazar($request, [
                    'conductor_sustituto_id' => 'El conductor retén tampoco marcó asistencia hoy.',
                ]);
            }
        }

        // 3. Determinar, para cada ayudante titular, si asiste él o su retén. Un mismo retén no
        //    puede cubrir a dos ayudantes distintos.
        $retenesAyudantes = (array) ($datos['ayudantes_retenes'] ?? []);
        $ayudantesFinales = [];
        $sustitutosUsados = [];

        foreach ($programacion->ayudantes as $titular) {
            if ($this->asistioHoy($titular->id, $hoy)) {
                $ayudantesFinales[] = $titular->id;

                continue;
            }

            $sustitutoId = $retenesAyudantes[$titular->id] ?? null;

            if (! $sustitutoId) {
                return $this->rechazar($request, [
                    "ayudantes_retenes.{$titular->id}" => "El ayudante {$titular->nombre_completo} no marcó asistencia hoy. Debe asignarle un retén.",
                ]);
            }

            if (in_array((int) $sustitutoId, $sustitutosUsados, true)) {
                return $this->rechazar($request, [
                    "ayudantes_retenes.{$titular->id}" => 'Ese retén ya fue asignado a otro ayudante.',
                ]);
            }

            $esAyudante = Personal::whereKey($sustitutoId)
                ->whereHas('funcion', fn ($q) => $q->where('nombre', 'Ayudante'))
                ->exists();

            if (! $esAyudante) {
                return $this->rechazar($request, [
                    "ayudantes_retenes.{$titular->id}" => 'El personal seleccionado como retén debe tener la función de Ayudante.',
                ]);
            }

            if (! $this->asistioHoy((int) $sustitutoId, $hoy)) {
                return $this->rechazar($request, [
                    "ayudantes_retenes.{$titular->id}" => 'Ese retén tampoco marcó asistencia hoy.',
                ]);
            }

            $ayudantesFinales[] = (int) $sustitutoId;
            $sustitutosUsados[] = (int) $sustitutoId;
        }

        // 4. El conductor no puede repetirse como ayudante
        if ($conductorFinalId && in_array((int) $conductorFinalId, $ayudantesFinales, true)) {
            return $this->rechazar($request, [
                'ayudantes_retenes' => 'El conductor no puede ser también uno de los ayudantes.',
            ]);
        }

        // 5. Iniciar el día: se usa el recorrido pendiente que generó la programación (o uno nuevo si no lo hay)
        $recorrido = Recorrido::where('programacion_id', $programacion->id)
            ->whereDate('fecha_ejecucion', $hoy)
            ->first() ?? new Recorrido;

        $recorrido->fill([
            'programacion_id' => $programacion->id,
            'fecha_ejecucion' => $hoy,
            'estado' => 'en_curso',
            'hora_inicio_real' => now(),
            'conductor_id' => $conductorFinalId,
            'ayudantes_finales' => $ayudantesFinales,
        ])->save();

        if ($programacion->estado === Programacion::ESTADO_PENDIENTE) {
            $programacion->update(['estado' => Programacion::ESTADO_INICIADO]);
            $programacion->registrarHistorial('iniciada', 'Primer recorrido iniciado el '.Carbon::parse($hoy)->format('d/m/Y').'.');
        }

        if ($request->wantsJson()) {
            return response()->json([
                'exito' => true,
                'message' => 'Recorrido iniciado correctamente.',
                'mensaje' => 'Recorrido iniciado correctamente.',
                'recorrido' => $recorrido,
            ], 201);
        }

        return redirect()->route('panel.recorridos.index')->with('exito', 'Recorrido iniciado correctamente.');
    }

    /**
     * Muestra el detalle del recorrido (útil para API y modal).
     */
    public function show(Recorrido $recorrido): JsonResponse|View
    {
        $recorrido->load([
            'turno', 'vehiculo.modelo', 'programacion.zona', 'programacion.ayudantes',
            'conductor', 'ayudantes',
            'coordenadas' => fn ($consulta) => $consulta->orderBy('registrado_en')->orderBy('id'),
        ]);

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json($recorrido);
        }

        return view('panel.recorridos.Detalle', [
            'recorrido' => $recorrido,
            'trayecto' => $recorrido->coordenadas->map(fn ($punto) => [$punto->latitud, $punto->longitud])->values(),
            'duracion' => $this->duracionLegible($recorrido),
        ]);
    }

    /**
     * Recorridos ya ejecutados (en curso, completados o cancelados) de un rango de fechas, con filtros.
     */
    public function historial(Request $request): View|JsonResponse
    {
        $filtros = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
            'conductor_id' => ['nullable', 'integer'],
            'zona_id' => ['nullable', 'integer'],
            'estado' => ['nullable', 'in:en_curso,completado,cancelado'],
        ]);

        $desde = $filtros['desde'] ?? now()->subDays(30)->toDateString();
        $hasta = $filtros['hasta'] ?? now()->toDateString();
        if ($desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        $consulta = Recorrido::query()
            ->where('estado', '!=', 'pendiente')
            ->whereBetween('fecha_ejecucion', [$desde, $hasta])
            ->when($filtros['conductor_id'] ?? null, fn ($q, $id) => $q->where('conductor_id', $id))
            ->when($filtros['zona_id'] ?? null, fn ($q, $id) => $q->whereHas('programacion', fn ($p) => $p->where('zona_id', $id)))
            ->when($filtros['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado));

        $conteos = (clone $consulta)->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado');

        // DataTables pagina, busca y ordena en el navegador; el tope evita traer años de golpe
        $recorridos = $consulta
            ->with(['turno', 'vehiculo', 'programacion.zona', 'conductor', 'ayudantes'])
            ->withCount('coordenadas')
            ->orderByDesc('fecha_ejecucion')
            ->orderByDesc('hora_inicio_real')
            ->orderByDesc('id')
            ->limit(self::MAXIMO_EN_HISTORIAL)
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $recorridos->map(fn (Recorrido $recorrido): array => $this->filaDeHistorial($recorrido))->values(),
                'conteos' => $this->resumenDeConteos($conteos),
                'desde' => Carbon::parse($desde)->format('d/m/Y'),
                'hasta' => Carbon::parse($hasta)->format('d/m/Y'),
            ]);
        }

        return view('panel.recorridos.Historial', [
            'recorridos' => $recorridos,
            'conteos' => $conteos,
            'filtros' => array_merge($filtros, ['desde' => $desde, 'hasta' => $hasta]),
            'conductores' => Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Conductor'))->ordenado()->get(),
            'zonas' => Zona::orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    /**
     * Un rechazo de validación: en JSON es un 422 con los errores; en un formulario clásico, vuelve con ellos.
     *
     * @param  array<string, string>  $errores
     */
    private function rechazar(Request $request, array $errores): RedirectResponse
    {
        if ($request->expectsJson()) {
            throw ValidationException::withMessages($errores);
        }

        return back()->withErrors($errores)->withInput();
    }

    private function codigoDe(Recorrido $recorrido): string
    {
        return '#REC-'.str_pad((string) $recorrido->id, 4, '0', STR_PAD_LEFT);
    }

    /** @return array<string, mixed> */
    private function filaPendiente(Programacion $programacion): array
    {
        $modelo = $programacion->vehiculo?->modelo?->nombre ?? '';

        return [
            'id' => $programacion->id,
            'turno' => $programacion->turno?->nombre ?? '—',
            'horario' => $programacion->turno ? substr($programacion->turno->hora_inicio, 0, 5).' - '.substr($programacion->turno->hora_fin, 0, 5) : '',
            'placa' => $programacion->vehiculo?->placa ?? '—',
            'vehiculo' => ($programacion->vehiculo?->placa ?? 'Vehículo').' ('.$modelo.')',
            'modelo' => $programacion->vehiculo ? ($modelo !== '' ? $modelo : 'Vehículo') : '',
            'zona' => $programacion->zona?->nombre ?? '—',
            'conductor' => $programacion->conductor?->nombre_completo,
            'conductor_asistio' => (bool) $programacion->conductor_asistio,
            'ayudantes' => $programacion->ayudantes->map(fn (Personal $ayudante): array => [
                'id' => $ayudante->id,
                'nombre' => $ayudante->nombre_completo,
                'asistio' => (bool) $ayudante->asistio_hoy,
            ])->values(),
            'requiere_reten' => (bool) $programacion->requiere_reten,
        ];
    }

    /** @return array<string, mixed> */
    private function filaDeHoy(Recorrido $recorrido): array
    {
        $programacion = $recorrido->programacion;
        $titulares = $programacion?->ayudantes->pluck('id') ?? collect();
        $esTitular = $recorrido->conductor_id === $programacion?->conductor_id;
        $vehiculo = ($recorrido->vehiculo?->placa ?? '—').' ('.($recorrido->vehiculo?->modelo?->nombre ?? '').')';

        return [
            'id' => $recorrido->id,
            'codigo' => $this->codigoDe($recorrido),
            'turno' => $recorrido->turno?->nombre ?? '—',
            'placa' => $recorrido->vehiculo?->placa ?? '—',
            'zona' => $programacion?->zona?->nombre ?? '—',
            'conductor' => $recorrido->conductor?->nombre_completo ?? '—',
            'conductor_titular' => $esTitular,
            'ayudantes' => $recorrido->ayudantes->map(fn (Personal $ayudante): array => [
                'nombre' => $ayudante->nombre_completo,
                'titular' => $titulares->contains($ayudante->id),
            ])->values(),
            'inicio' => $recorrido->hora_inicio_real?->format('H:i') ?? '—',
            'estado' => $recorrido->estado,
            'estado_texto' => $this->textoDeEstado($recorrido->estado),
            'puede_finalizar' => $recorrido->estado === 'en_curso',
            'ver_url' => route('panel.recorridos.show', $recorrido),
            'actualizar_url' => route('panel.recorridos.update', $recorrido),
            'eliminar_url' => route('panel.recorridos.destroy', $recorrido),
            'detalle' => [
                'codigo' => $this->codigoDe($recorrido),
                'turno' => $recorrido->turno?->nombre ?? '—',
                'vehiculo' => $vehiculo,
                'zona' => $programacion?->zona?->nombre ?? '—',
                'conductor' => ($recorrido->conductor?->nombre_completo ?? '—').($esTitular ? ' (Titular)' : ' (Retén Asignado)'),
                'ayudante' => $recorrido->ayudantes->isEmpty()
                    ? 'Sin ayudante'
                    : $recorrido->ayudantes->map(fn (Personal $ayudante): string => $ayudante->nombre_completo.($titulares->contains($ayudante->id) ? '' : ' (Retén)'))->implode(', '),
                'hora_inicio' => $recorrido->hora_inicio_real?->format('d/m/Y H:i:s') ?? '—',
                'hora_fin' => $recorrido->hora_fin_real?->format('d/m/Y H:i:s') ?? 'En ejecución',
                'estado' => $this->textoDeEstado($recorrido->estado),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function filaDeHistorial(Recorrido $recorrido): array
    {
        $ayudantes = $recorrido->ayudantes->count();

        return [
            'id' => $recorrido->id,
            'codigo' => $this->codigoDe($recorrido),
            'fecha' => [
                'mostrar' => $recorrido->fecha_ejecucion?->format('d/m/Y') ?? '',
                'ordenar' => ($recorrido->fecha_ejecucion?->format('Y-m-d') ?? '').' '.($recorrido->hora_inicio_real?->format('H:i') ?? ''),
            ],
            'turno' => $recorrido->turno?->nombre ?? '—',
            'zona' => $recorrido->programacion?->zona?->nombre ?? '—',
            'placa' => $recorrido->vehiculo?->placa ?? '—',
            'conductor' => $recorrido->conductor?->nombre_completo ?? '—',
            'ayudantes_texto' => $ayudantes === 0 ? 'Sin ayudantes' : $ayudantes.' '.Str::plural('ayudante', $ayudantes),
            'horario' => ($recorrido->hora_inicio_real?->format('H:i') ?? '—').' – '
                .($recorrido->hora_fin_real?->format('H:i') ?? ($recorrido->estado === 'en_curso' ? 'en ruta' : '—')),
            'puntos_gps' => (int) $recorrido->coordenadas_count,
            'estado' => $recorrido->estado,
            'estado_texto' => $this->textoDeEstado($recorrido->estado),
            'ver_url' => route('panel.recorridos.show', $recorrido),
        ];
    }

    /** @return array{id: int, nombre: string, presente: bool} */
    private function filaReten(Personal $persona): array
    {
        return ['id' => $persona->id, 'nombre' => $persona->nombre_completo, 'presente' => (bool) $persona->asistio_hoy];
    }

    /**
     * @param  Collection<string, int>  $conteos
     * @return array<string, int>
     */
    private function resumenDeConteos($conteos): array
    {
        return [
            'total' => (int) $conteos->sum(),
            'completado' => (int) ($conteos['completado'] ?? 0),
            'en_curso' => (int) ($conteos['en_curso'] ?? 0),
            'cancelado' => (int) ($conteos['cancelado'] ?? 0),
        ];
    }

    private function textoDeEstado(string $estado): string
    {
        return match ($estado) {
            'en_curso' => 'En Curso',
            'completado' => 'Completado',
            'cancelado' => 'Cancelado',
            default => ucfirst($estado),
        };
    }

    /**
     * "2 h 15 min" entre el inicio y el fin real (o hasta ahora si sigue en curso).
     */
    private function duracionLegible(Recorrido $recorrido): ?string
    {
        if (! $recorrido->hora_inicio_real) {
            return null;
        }

        $fin = $recorrido->hora_fin_real ?? ($recorrido->estado === 'en_curso' ? now() : null);
        if (! $fin) {
            return null;
        }

        $minutos = max(0, (int) $recorrido->hora_inicio_real->diffInMinutes($fin));

        return $minutos >= 60 ? intdiv($minutos, 60).' h '.($minutos % 60).' min' : $minutos.' min';
    }

    /**
     * Actualiza el estado del recorrido (ej. marcar como completado o cancelado).
     */
    public function update(Request $request, Recorrido $recorrido): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'estado' => ['required', 'string', 'in:en_curso,completado,cancelado'],
            'hora_fin_real' => ['nullable', 'date'],
        ]);

        if ($recorrido->estado !== 'en_curso' && $datos['estado'] !== $recorrido->estado) {
            return $this->rechazar($request, [
                'estado' => "Un recorrido {$recorrido->estado} ya no puede cambiar de estado.",
            ]);
        }

        if ($datos['estado'] === 'completado' && ! $recorrido->hora_fin_real) {
            $datos['hora_fin_real'] = now();
        }

        $recorrido->update($datos);
        $recorrido->programacion->finalizarSiTerminoTodo();

        return $this->responderPanel($request, 'Recorrido actualizado correctamente.', 'panel.recorridos.index');
    }

    /**
     * Elimina un recorrido si no tiene coordenadas vinculadas.
     */
    public function destroy(Request $request, Recorrido $recorrido): RedirectResponse|JsonResponse
    {
        if ($recorrido->coordenadas()->exists()) {
            return $this->rechazar($request, [
                'error' => 'No se puede eliminar el recorrido porque contiene coordenadas de monitoreo registradas.',
            ]);
        }

        $recorrido->delete();

        return $this->responderPanel($request, 'Recorrido eliminado correctamente.', 'panel.recorridos.index');
    }
}
