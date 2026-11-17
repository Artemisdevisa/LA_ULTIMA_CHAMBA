<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\HistorialProgramacion;
use App\Models\MotivoCambio;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Recorrido;
use App\Models\Turno;
use App\Models\Vacacion;
use App\Models\Vehiculo;
use App\Models\Zona;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CambioController extends Controller
{
    /**
     * Tipos de cambio masivo: lo que se reemplaza en cada día del rango.
     */
    private const TIPOS_DE_CAMBIO = [
        'turno' => 'Turno',
        'conductor' => 'Conductor',
        'ocupante' => 'Ocupante',
        'vehiculo' => 'Vehículo',
    ];

    /**
     * La vista carga el historial por AJAX y DataTables lo pagina en el navegador.
     * Los filtros de fecha y tipo llegan por la URL y se aplican aquí.
     */
    public function index(Request $request): View|JsonResponse
    {
        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin = $request->input('fecha_fin');
        $tipoCambio = $request->input('tipo_cambio');

        $query = HistorialProgramacion::with([
            'programacion.zona',
            'programacion.turno',
            'programacion.vehiculo.modelo',
            'programacion.conductor',
        ]);

        if ($fechaInicio) {
            $query->whereDate('created_at', '>=', $fechaInicio);
        }

        if ($fechaFin) {
            $query->whereDate('created_at', '<=', $fechaFin);
        }

        if ($tipoCambio && $tipoCambio !== 'todos') {
            if ($tipoCambio === 'turno') {
                $query->where(function ($q) {
                    $q->whereJsonContainsKey('cambios->Turno')
                        ->orWhere('detalle', 'like', '%turno%');
                });
            } elseif ($tipoCambio === 'vehiculo') {
                $query->where(function ($q) {
                    $q->whereJsonContainsKey('cambios->Vehículo')
                        ->orWhere('detalle', 'like', '%vehiculo%')
                        ->orWhere('detalle', 'like', '%vehículo%');
                });
            } elseif ($tipoCambio === 'conductor') {
                $query->where(function ($q) {
                    $q->whereJsonContainsKey('cambios->Conductor')
                        ->orWhere('detalle', 'like', '%conductor%');
                });
            } elseif ($tipoCambio === 'ayudantes') {
                $query->where(function ($q) {
                    $q->whereJsonContainsKey('cambios->Ayudantes')
                        ->orWhere('detalle', 'like', '%ayudante%');
                });
            } elseif ($tipoCambio === 'masivo') {
                $query->where('accion', 'cambio_masivo');
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $query->orderByDesc('id')->get()->map(fn (HistorialProgramacion $item): array => [
                    'id' => $item->id,
                    'fecha' => [
                        'mostrar' => $item->created_at?->format('d/m/Y H:i:s') ?? '',
                        'ordenar' => $item->created_at?->getTimestamp() ?? 0,
                    ],
                    'programacion_id' => $item->programacion_id,
                    'dia' => $item->fecha?->format('d/m/Y'),
                    'programacion_url' => $item->programacion
                        ? route('panel.programaciones.index', ['buscar' => $item->programacion_id])
                        : null,
                    'zona' => $item->programacion?->zona?->nombre ?? 'Zona',
                    'turno' => $item->programacion?->turno?->nombre ?? 'Turno',
                    'accion' => $item->accion,
                    'usuario' => $item->usuario_nombre ?: 'Sistema',
                    'detalle' => $item->detalle ?: 'Sin detalle adicional',
                    'ver_url' => route('panel.cambios.historial.show', $item),
                    'eliminar_url' => route('panel.cambios.historial.destroy', $item),
                ]),
            ]);
        }

        // Datos para los modales de Cambio Masivo
        $zonas = Zona::where('estado', true)->orderBy('nombre')->get();
        $turnos = Turno::orderBy('hora_inicio')->get();
        $vehiculos = Vehiculo::where('estado', true)->with('modelo')->orderBy('placa')->get();
        $conductores = Personal::where('activo', true)
            ->whereHas('funcion', fn ($q) => $q->where('nombre', 'Conductor'))
            ->ordenado()
            ->get();
        $ayudantes = Personal::where('activo', true)
            ->whereHas('funcion', fn ($q) => $q->where('nombre', 'Ayudante'))
            ->ordenado()
            ->get();
        $motivos = MotivoCambio::where('activo', true)->orderBy('nombre')->get();

        return view('panel.cambios.historial.Index', compact(
            'zonas',
            'turnos',
            'vehiculos',
            'conductores',
            'ayudantes',
            'motivos',
            'fechaInicio',
            'fechaFin',
            'tipoCambio'
        ));
    }

    /**
     * Obtiene el detalle visual de un cambio específico (para #modalDetallesCambio).
     */
    public function show(HistorialProgramacion $historial): JsonResponse
    {
        $historial->load(['programacion.zona', 'programacion.turno', 'programacion.vehiculo']);

        $prog = $historial->programacion;

        // Estructurar lista de cambios antes vs después
        $cambiosEstructurados = [];
        if (is_array($historial->cambios)) {
            foreach ($historial->cambios as $campo => $valores) {
                $cambiosEstructurados[] = [
                    'campo' => (string) $campo,
                    'antes' => is_array($valores) ? ($valores['antes'] ?? '—') : '—',
                    'despues' => is_array($valores) ? ($valores['despues'] ?? '—') : '—',
                ];
            }
        }

        return response()->json([
            'success' => true,
            'historial' => [
                'id' => $historial->id,
                'fecha' => $historial->created_at?->format('d/m/Y H:i') ?? '—',
                'usuario' => $historial->usuario_nombre ?: 'Sistema',
                'accion' => $historial->accion,
                'dia' => $historial->fecha?->format('d/m/Y'),
                'detalle' => $historial->detalle ?: 'Sin detalle registrado',
                'programacion' => [
                    'id' => $prog?->id ?? '—',
                    'zona' => $prog?->zona?->nombre ?? '—',
                    'turno' => $prog?->turno?->nombre ?? '—',
                    'vehiculo' => $prog?->vehiculo?->placa ?? '—',
                ],
                'cambios' => $cambiosEstructurados,
            ],
        ]);
    }

    /**
     * Elimina un registro del historial de cambios.
     */
    public function destroy(HistorialProgramacion $historial): JsonResponse
    {
        $historial->delete();

        return response()->json([
            'success' => true,
            'message' => 'Registro del historial eliminado correctamente.',
        ]);
    }

    /**
     * Vista previa del cambio masivo: corre las mismas validaciones que la aplicación y dice cuántos días
     * y programaciones se van a modificar, sin guardar nada.
     */
    public function previsualizarMasivo(Request $request): JsonResponse
    {
        $analisis = $this->analizarCambioMasivo($request);

        if ($analisis['errores'] !== []) {
            return response()->json(['success' => false, 'errores' => $analisis['errores']], 422);
        }

        return response()->json(array_merge(['success' => true], $analisis['datos']));
    }

    /**
     * Cambio masivo: reemplaza un turno, vehículo, conductor u ocupante en todos los días pendientes del rango
     * de una zona. Solo cambian esos días (la programación general y los demás días quedan igual) y cada día
     * deja su propio registro en el historial, con su fecha.
     */
    public function masivo(Request $request): JsonResponse
    {
        $analisis = $this->analizarCambioMasivo($request);

        if ($analisis['errores'] !== []) {
            return response()->json(['success' => false, 'errores' => $analisis['errores']], 422);
        }

        $dias = $analisis['dias'];

        if ($dias->isEmpty()) {
            return response()->json([
                'success' => false,
                'errores' => ['No hay días pendientes en ese rango y zona que usen el recurso a reemplazar.'],
            ], 422);
        }

        $tipoCambio = (string) $request->input('tipo_cambio');
        $origenId = (int) $request->input('recurso_origen_id');
        $destinoId = (int) $request->input('recurso_destino_id');
        $motivo = trim((string) $request->input('motivo')).' - '.trim((string) $request->input('descripcion'));
        $detalle = Str::limit('Cambio masivo ('.self::TIPOS_DE_CAMBIO[$tipoCambio].'): '.$motivo, 255);

        DB::transaction(function () use ($dias, $tipoCambio, $origenId, $destinoId, $motivo, $detalle) {
            /** @var Recorrido $dia */
            foreach ($dias as $dia) {
                $programacion = $dia->programacion;
                $antes = $dia->resumenParaHistorial();

                $dia->update(match ($tipoCambio) {
                    'turno' => ['turno_id' => $destinoId],
                    'vehiculo' => ['vehiculo_id' => $destinoId],
                    'conductor' => ['conductor_id' => $destinoId],
                    default => ['ayudantes_finales' => $this->ayudantesConReemplazo($dia, $origenId, $destinoId)],
                });

                $diferencias = Programacion::diferencias($antes, $dia->resumenParaHistorial());

                foreach ($diferencias as $campo => $cambio) {
                    $diferencias[$campo]['motivo'] = $motivo;
                }

                $programacion->update(['estado' => Programacion::ESTADO_REPROGRAMADO]);
                $programacion->registrarHistorial('cambio_masivo', $detalle, $diferencias, $dia->fecha_ejecucion->toDateString());
            }
        });

        $totalProgramaciones = $dias->pluck('programacion_id')->unique()->count();

        return response()->json([
            'success' => true,
            'afectadas' => $dias->count(),
            'message' => "Cambio masivo aplicado: se actualizaron {$dias->count()} día(s) de {$totalProgramaciones} programación(es). Los días fuera del rango no cambiaron.",
        ]);
    }

    /**
     * Valida el cambio masivo y busca los días que afecta: los pendientes del rango (desde hoy), de programaciones
     * no finalizadas de la zona, que hoy usan el recurso a reemplazar. Lo usan la vista previa y la aplicación,
     * así las dos revisan exactamente lo mismo.
     *
     * @return array{errores: list<string>, dias: EloquentCollection<int, Recorrido>, datos: array<string, mixed>}
     */
    private function analizarCambioMasivo(Request $request): array
    {
        $validador = Validator::make($request->all(), [
            'fecha_inicio' => ['required', 'date', 'after_or_equal:today'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'zona_id' => ['required', 'integer', 'exists:zonas,id'],
            'tipo_cambio' => ['required', 'string', Rule::in(array_keys(self::TIPOS_DE_CAMBIO))],
            'recurso_origen_id' => ['required', 'integer'],
            'recurso_destino_id' => ['required', 'integer', 'different:recurso_origen_id'],
            'motivo' => ['required', 'string', 'max:150'],
            'descripcion' => ['required', 'string', 'max:200'],
        ], [
            'fecha_inicio.required' => 'La fecha de inicio es requerida.',
            'fecha_inicio.after_or_equal' => 'La fecha de inicio no puede ser anterior a hoy.',
            'fecha_fin.required' => 'La fecha de fin es requerida.',
            'fecha_fin.after_or_equal' => 'La fecha de fin debe ser posterior o igual a la de inicio.',
            'zona_id.required' => 'Debe seleccionar una zona.',
            'recurso_origen_id.required' => 'Debe seleccionar el recurso a reemplazar.',
            'recurso_destino_id.required' => 'Debe seleccionar el nuevo recurso.',
            'recurso_destino_id.different' => 'El nuevo recurso debe ser diferente al recurso a reemplazar.',
            'motivo.required' => 'Debe seleccionar un motivo para el cambio masivo.',
            'descripcion.required' => 'Debe escribir el detalle del motivo.',
        ]);

        $vacio = new EloquentCollection;

        if ($validador->fails()) {
            return ['errores' => $validador->errors()->all(), 'dias' => $vacio, 'datos' => []];
        }

        $inicio = (string) $request->input('fecha_inicio');
        $fin = (string) $request->input('fecha_fin');
        $zonaId = (int) $request->input('zona_id');
        $tipo = (string) $request->input('tipo_cambio');
        $origenId = (int) $request->input('recurso_origen_id');
        $destinoId = (int) $request->input('recurso_destino_id');

        // El recurso nuevo debe existir y estar disponible
        $errorDestino = match ($tipo) {
            'turno' => Turno::whereKey($destinoId)->exists() ? null : 'El nuevo turno no existe.',
            'vehiculo' => Vehiculo::whereKey($destinoId)->where('estado', true)->exists() ? null : 'El nuevo vehículo debe estar activo.',
            'conductor' => $this->esPersonalActivoCon($destinoId, 'Conductor') ? null : 'El nuevo conductor debe estar activo y tener la función de Conductor.',
            default => $this->esPersonalActivoCon($destinoId, 'Ayudante') ? null : 'El nuevo ocupante debe estar activo y tener la función de Ayudante.',
        };

        if ($errorDestino) {
            return ['errores' => [$errorDestino], 'dias' => $vacio, 'datos' => []];
        }

        $dias = Recorrido::with(['programacion.zona', 'turno', 'vehiculo', 'conductor', 'ayudantes'])
            ->where('estado', 'pendiente')
            ->whereDate('fecha_ejecucion', '>=', $inicio)
            ->whereDate('fecha_ejecucion', '<=', $fin)
            ->whereHas('programacion', fn ($consulta) => $consulta->where('zona_id', $zonaId)->where('estado', '!=', Programacion::ESTADO_FINALIZADA))
            ->when($tipo === 'turno', fn ($consulta) => $consulta->where('turno_id', $origenId))
            ->when($tipo === 'vehiculo', fn ($consulta) => $consulta->where('vehiculo_id', $origenId))
            ->when($tipo === 'conductor', fn ($consulta) => $consulta->where('conductor_id', $origenId))
            ->when($tipo === 'ocupante', fn ($consulta) => $consulta->whereHas('ayudantes', fn ($ayudantes) => $ayudantes->whereKey($origenId)))
            ->orderBy('fecha_ejecucion')
            ->get();

        $errores = $dias->isEmpty() ? [] : $this->problemasDelCambioMasivo($dias, $tipo, $origenId, $destinoId);

        return [
            'errores' => $errores,
            'dias' => $dias,
            'datos' => [
                'total_afectadas' => $dias->count(),
                'total_programaciones' => $dias->pluck('programacion_id')->unique()->count(),
                'tipo_cambio' => self::TIPOS_DE_CAMBIO[$tipo],
                'recurso_origen_texto' => $this->nombreDelRecurso($tipo, $origenId),
                'recurso_destino_texto' => $this->nombreDelRecurso($tipo, $destinoId),
                'rango_fechas' => Carbon::parse($inicio)->format('d/m/Y').' al '.Carbon::parse($fin)->format('d/m/Y'),
                'zona_texto' => Zona::find($zonaId)?->nombre ?? 'Zona #'.$zonaId,
                'motivo' => $request->input('motivo'),
                'descripcion' => $request->input('descripcion'),
                'dias' => $dias->map(fn (Recorrido $dia) => $dia->fecha_ejecucion->format('d/m/Y').' · Prog. #'.$dia->programacion_id)->take(50)->values(),
            ],
        ];
    }

    /**
     * Revisa cómo quedaría cada día tras el cambio: capacidad del vehículo, que la persona nueva no esté ya en
     * ese día, su contrato y vacaciones en esas fechas, y que no choque con otro recorrido del mismo día y turno
     * (ni con los demás días del propio cambio masivo).
     *
     * @param  EloquentCollection<int, Recorrido>  $dias
     * @return list<string>
     */
    private function problemasDelCambioMasivo(EloquentCollection $dias, string $tipo, int $origenId, int $destinoId): array
    {
        $problemas = [];
        $esPersona = in_array($tipo, ['conductor', 'ocupante'], true);

        // Cómo queda cada día afectado (turno, vehículo y personas)
        $resultantes = $dias->map(function (Recorrido $dia) use ($tipo, $origenId, $destinoId) {
            $ayudantes = $dia->ayudantes->pluck('id')->map(fn ($id) => (int) $id)->all();

            return [
                'id' => $dia->id,
                'programacion_id' => $dia->programacion_id,
                'fecha' => $dia->fecha_ejecucion->toDateString(),
                'turno_id' => $tipo === 'turno' ? $destinoId : (int) $dia->turno_id,
                'vehiculo_id' => $tipo === 'vehiculo' ? $destinoId : (int) $dia->vehiculo_id,
                'personas' => array_values(array_filter([
                    $tipo === 'conductor' ? $destinoId : ($dia->conductor_id ? (int) $dia->conductor_id : null),
                    ...($tipo === 'ocupante' ? $this->ayudantesConReemplazo($dia, $origenId, $destinoId) : $ayudantes),
                ])),
                'personas_antes' => array_values(array_filter([$dia->conductor_id ? (int) $dia->conductor_id : null, ...$ayudantes])),
            ];
        });

        if ($tipo === 'vehiculo') {
            $vehiculo = Vehiculo::find($destinoId);

            foreach ($resultantes as $dia) {
                if (count($dia['personas']) > $vehiculo->capacidad_ocupantes) {
                    $problemas[] = "El vehículo {$vehiculo->placa} solo admite {$vehiculo->capacidad_ocupantes} personas y el día {$this->fechaCorta($dia['fecha'])} de la programación #{$dia['programacion_id']} tiene ".count($dia['personas']).'.';
                }
            }
        }

        if ($esPersona) {
            $persona = Personal::with(['contratos', 'vacaciones' => fn ($consulta) => $consulta->aprobadas()])->find($destinoId);

            // La persona nueva no puede estar ya en ese mismo día (con otro rol)
            foreach ($resultantes as $dia) {
                if (in_array($destinoId, $dia['personas_antes'], true)) {
                    $problemas[] = "{$persona->nombre_legible} ya está asignado el día {$this->fechaCorta($dia['fecha'])} en la programación #{$dia['programacion_id']}.";
                }
            }

            $fechas = $resultantes->pluck('fecha')->unique()->values()->all();

            $sinContrato = array_filter($fechas, fn (string $fecha) => ! $persona->contratos->contains(
                fn (Contrato $contrato) => $contrato->activo
                    && $contrato->fecha_inicio->toDateString() <= $fecha
                    && ($contrato->fecha_termino === null || $contrato->fecha_termino->toDateString() >= $fecha)
            ));

            if ($sinContrato !== []) {
                $problemas[] = "{$persona->nombre_legible} no tiene contrato vigente en: {$this->textoDeFechas($sinContrato)}.";
            }

            $enVacaciones = array_filter($fechas, fn (string $fecha) => $persona->vacaciones->contains(
                fn (Vacacion $vacacion) => $vacacion->fecha_inicio->toDateString() <= $fecha && $vacacion->fecha_fin->toDateString() >= $fecha
            ));

            if ($enVacaciones !== []) {
                $problemas[] = "{$persona->nombre_legible} tiene vacaciones aprobadas en: {$this->textoDeFechas($enVacaciones)}.";
            }
        }

        // Choques con otros recorridos del mismo día y turno: los que no se tocan (como están) y los del propio lote (como quedarían)
        $otros = Recorrido::with('ayudantes')
            ->whereIn('fecha_ejecucion', $resultantes->pluck('fecha')->unique()->values()->all())
            ->where('estado', '!=', 'cancelado')
            ->whereNotIn('id', $resultantes->pluck('id')->all())
            ->get()
            ->map(fn (Recorrido $otro) => [
                'id' => $otro->id,
                'programacion_id' => $otro->programacion_id,
                'fecha' => $otro->fecha_ejecucion->toDateString(),
                'turno_id' => (int) $otro->turno_id,
                'vehiculo_id' => (int) $otro->vehiculo_id,
                'personas' => array_values(array_filter([$otro->conductor_id ? (int) $otro->conductor_id : null, ...$otro->ayudantes->pluck('id')->map(fn ($id) => (int) $id)->all()])),
            ]);

        $todos = $resultantes->concat($otros);

        foreach ($resultantes as $dia) {
            // Qué se revisa depende de lo que cambia: con turno nuevo, todo; con vehículo, el vehículo; con persona, esa persona
            $revisarVehiculo = in_array($tipo, ['turno', 'vehiculo'], true);
            $personasARevisar = match ($tipo) {
                'turno' => $dia['personas'],
                'conductor', 'ocupante' => [$destinoId],
                default => [],
            };

            foreach ($todos as $otro) {
                if ($otro['id'] === $dia['id'] || $otro['fecha'] !== $dia['fecha'] || $otro['turno_id'] !== $dia['turno_id']) {
                    continue;
                }

                $fecha = $this->fechaCorta($dia['fecha']);

                if ($revisarVehiculo && $otro['vehiculo_id'] === $dia['vehiculo_id']) {
                    $placa = Vehiculo::find($dia['vehiculo_id'])?->placa ?? 'el vehículo';
                    $par = collect([$dia['programacion_id'], $otro['programacion_id']])->sort()->implode(' y #');
                    $problemas[] = "El {$fecha}, {$placa} quedaría en dos recorridos del mismo turno (programaciones #{$par}).";
                }

                foreach (array_intersect($personasARevisar, $otro['personas']) as $personalId) {
                    $par = collect([$dia['programacion_id'], $otro['programacion_id']])->sort()->implode(' y #');
                    $nombre = Personal::withTrashed()->find($personalId)?->nombre_legible ?? 'Una persona';
                    $problemas[] = "El {$fecha}, {$nombre} quedaría en dos recorridos del mismo turno (programaciones #{$par}).";
                }
            }
        }

        return array_values(array_unique($problemas));
    }

    /**
     * Ayudantes de un día con el ocupante reemplazado por el nuevo.
     *
     * @return list<int>
     */
    private function ayudantesConReemplazo(Recorrido $dia, int $origenId, int $destinoId): array
    {
        return array_values(array_unique($dia->ayudantes->pluck('id')
            ->map(fn ($id) => (int) $id === $origenId ? $destinoId : (int) $id)
            ->all()));
    }

    private function esPersonalActivoCon(int $personalId, string $funcion): bool
    {
        return Personal::whereKey($personalId)->where('activo', true)
            ->whereHas('funcion', fn ($consulta) => $consulta->where('nombre', $funcion))
            ->exists();
    }

    private function nombreDelRecurso(string $tipo, int $id): string
    {
        return match ($tipo) {
            'turno' => Turno::find($id)?->nombre ?? 'Turno #'.$id,
            'vehiculo' => Vehiculo::find($id)?->placa ?? 'Vehículo #'.$id,
            default => Personal::withTrashed()->find($id)?->nombre_completo ?? 'Personal #'.$id,
        };
    }

    private function fechaCorta(string $fecha): string
    {
        return Carbon::parse($fecha)->format('d/m/Y');
    }

    /**
     * Hasta 5 fechas en d/m/Y y "…" si hay más.
     *
     * @param  array<int, string>  $fechas
     */
    private function textoDeFechas(array $fechas): string
    {
        $fechas = array_values($fechas);
        $texto = collect($fechas)->take(5)->map(fn (string $fecha) => date('d/m/Y', strtotime($fecha)))->implode(', ');

        return count($fechas) > 5 ? $texto.'…' : $texto;
    }
}
