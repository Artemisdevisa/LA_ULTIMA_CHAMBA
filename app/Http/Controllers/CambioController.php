<?php

namespace App\Http\Controllers;

use App\Models\Feriado;
use App\Models\HistorialProgramacion;
use App\Models\MotivoCambio;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Recorrido;
use App\Models\Turno;
use App\Models\Vacacion;
use App\Models\Vehiculo;
use App\Models\Zona;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class CambioController extends Controller
{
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
        $motivos = MotivoCambio::where('activo', true)->orderBy('nombre')->get();

        return view('panel.cambios.historial.Index', compact(
            'zonas',
            'turnos',
            'vehiculos',
            'conductores',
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
     * Previsualiza el impacto de una operación masiva antes de confirmar.
     */
    public function previsualizarMasivo(Request $request): JsonResponse
    {
        $validador = Validator::make($request->all(), [
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'zona_id' => ['nullable', 'integer', 'exists:zonas,id'],
            'tipo_cambio' => ['required', 'string', 'in:turno,vehiculo,conductor'],
            'recurso_origen_id' => ['required', 'integer'],
            'recurso_destino_id' => ['required', 'integer', 'different:recurso_origen_id'],
            'motivo' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ], [
            'fecha_inicio.required' => 'La fecha de inicio es requerida.',
            'fecha_fin.required' => 'La fecha de fin es requerida.',
            'fecha_fin.after_or_equal' => 'La fecha de fin debe ser posterior o igual a la de inicio.',
            'recurso_destino_id.different' => 'El nuevo recurso debe ser diferente al recurso a reemplazar.',
            'motivo.required' => 'Debe seleccionar un motivo para el cambio masivo.',
        ]);

        if ($validador->fails()) {
            return response()->json([
                'success' => false,
                'errores' => $validador->errors()->all(),
            ], 422);
        }

        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin = $request->input('fecha_fin');
        $zonaId = $request->filled('zona_id') ? (int) $request->input('zona_id') : null;
        $tipoCambio = $request->input('tipo_cambio');
        $recursoOrigenId = (int) $request->input('recurso_origen_id');
        $recursoDestinoId = (int) $request->input('recurso_destino_id');

        $query = Programacion::whereDate('fecha_inicio', '<=', $fechaFin)
            ->whereDate('fecha_termino', '>=', $fechaInicio)
            ->where('estado', '!=', Programacion::ESTADO_FINALIZADA);

        if ($zonaId) {
            $query->where('zona_id', $zonaId);
        }

        if ($tipoCambio === 'turno') {
            $query->where('turno_id', $recursoOrigenId);
            $origenTexto = Turno::find($recursoOrigenId)?->nombre ?? ('Turno #'.$recursoOrigenId);
            $destinoTexto = Turno::find($recursoDestinoId)?->nombre ?? ('Turno #'.$recursoDestinoId);
        } elseif ($tipoCambio === 'vehiculo') {
            $query->where('vehiculo_id', $recursoOrigenId);
            $origenTexto = Vehiculo::find($recursoOrigenId)?->placa ?? ('Vehículo #'.$recursoOrigenId);
            $destinoTexto = Vehiculo::find($recursoDestinoId)?->placa ?? ('Vehículo #'.$recursoDestinoId);
        } else {
            $query->where('conductor_id', $recursoOrigenId);
            $origenTexto = Personal::find($recursoOrigenId)?->nombre_completo ?? ('Personal #'.$recursoOrigenId);
            $destinoTexto = Personal::find($recursoDestinoId)?->nombre_completo ?? ('Personal #'.$recursoDestinoId);
        }

        $programaciones = $query->with(['zona', 'turno'])->get();
        $totalAfectadas = $programaciones->count();

        if ($tipoCambio === 'conductor') {
            $problemas = $this->problemasDelConductorNuevo($recursoDestinoId, $programaciones);

            if ($problemas !== []) {
                return response()->json(['success' => false, 'errores' => $problemas], 422);
            }
        }

        $zonaTexto = $zonaId ? (Zona::find($zonaId)?->nombre ?? 'Zona #'.$zonaId) : 'Todas las zonas';

        return response()->json([
            'success' => true,
            'total_afectadas' => $totalAfectadas,
            'tipo_cambio' => ucfirst($tipoCambio),
            'recurso_origen_texto' => $origenTexto,
            'recurso_destino_texto' => $destinoTexto,
            'rango_fechas' => date('d/m/Y', strtotime($fechaInicio)).' al '.date('d/m/Y', strtotime($fechaFin)),
            'zona_texto' => $zonaTexto,
            'motivo' => $request->input('motivo'),
            'descripcion' => $request->input('descripcion') ?: 'Sin descripción adicional',
        ]);
    }

    /**
     * Aplica el cambio masivo dentro de una transacción DB y genera el historial.
     */
    public function masivo(Request $request): JsonResponse
    {
        $validador = Validator::make($request->all(), [
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'zona_id' => ['nullable', 'integer', 'exists:zonas,id'],
            'tipo_cambio' => ['required', 'string', 'in:turno,vehiculo,conductor'],
            'recurso_origen_id' => ['required', 'integer'],
            'recurso_destino_id' => ['required', 'integer', 'different:recurso_origen_id'],
            'motivo' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validador->fails()) {
            return response()->json([
                'success' => false,
                'errores' => $validador->errors()->all(),
            ], 422);
        }

        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin = $request->input('fecha_fin');
        $zonaId = $request->filled('zona_id') ? (int) $request->input('zona_id') : null;
        $tipoCambio = $request->input('tipo_cambio');
        $recursoOrigenId = (int) $request->input('recurso_origen_id');
        $recursoDestinoId = (int) $request->input('recurso_destino_id');
        $motivo = trim((string) $request->input('motivo'));
        $descripcion = trim((string) $request->input('descripcion'));

        $query = Programacion::with(['recorridos', 'ayudantes', 'vehiculo', 'conductor', 'turno', 'zona'])
            ->whereDate('fecha_inicio', '<=', $fechaFin)
            ->whereDate('fecha_termino', '>=', $fechaInicio)
            ->where('estado', '!=', Programacion::ESTADO_FINALIZADA);

        if ($zonaId) {
            $query->where('zona_id', $zonaId);
        }

        if ($tipoCambio === 'turno') {
            $query->where('turno_id', $recursoOrigenId);
        } elseif ($tipoCambio === 'vehiculo') {
            $query->where('vehiculo_id', $recursoOrigenId);
        } else {
            $query->where('conductor_id', $recursoOrigenId);
        }

        $programaciones = $query->get();

        if ($programaciones->isEmpty()) {
            return response()->json([
                'success' => false,
                'errores' => ['No se encontraron programaciones activas que coincidan con los filtros seleccionados.'],
            ], 422);
        }

        // Se repite aquí la revisión de la vista previa: entre una y otra pudo cambiar algo (p. ej. se aprobaron vacaciones)
        if ($tipoCambio === 'conductor') {
            $problemas = $this->problemasDelConductorNuevo($recursoDestinoId, $programaciones);

            if ($problemas !== []) {
                return response()->json(['success' => false, 'errores' => $problemas], 422);
            }
        }

        $totalModificadas = 0;

        DB::transaction(function () use ($programaciones, $tipoCambio, $recursoDestinoId, $motivo, $descripcion, &$totalModificadas) {
            /** @var Programacion $prog */
            foreach ($programaciones as $prog) {
                $antes = $prog->resumenParaHistorial();

                if ($tipoCambio === 'turno') {
                    $prog->turno_id = $recursoDestinoId;
                } elseif ($tipoCambio === 'vehiculo') {
                    $prog->vehiculo_id = $recursoDestinoId;
                } elseif ($tipoCambio === 'conductor') {
                    $prog->conductor_id = $recursoDestinoId;
                }

                $prog->estado = Programacion::ESTADO_REPROGRAMADO;
                $prog->save();

                if ($prog->recorridos()->exists()) {
                    $prog->generarDias(now()->toDateString());
                }

                $despues = $prog->resumenParaHistorial();
                $diferencias = Programacion::diferencias($antes, $despues);

                $detalleTexto = "Cambio masivo ({$tipoCambio}): {$motivo}".($descripcion ? " - {$descripcion}" : '');

                $prog->registrarHistorial('cambio_masivo', $detalleTexto, $diferencias);
                $totalModificadas++;
            }
        });

        return response()->json([
            'success' => true,
            'afectadas' => $totalModificadas,
            'message' => "Cambio masivo ejecutado con éxito. Se actualizaron {$totalModificadas} programación(es).",
        ]);
    }

    /**
     * Revisa que el conductor nuevo pueda quedarse con esas programaciones en los días que se van a rehacer
     * (desde hoy hasta el fin de cada una, sin feriados): activo y con la función de Conductor, con contrato
     * vigente, sin vacaciones aprobadas y sin otro recorrido en el mismo turno esos días.
     *
     * @param  Collection<int, Programacion>  $programaciones
     * @return list<string>
     */
    private function problemasDelConductorNuevo(int $conductorId, Collection $programaciones): array
    {
        $conductor = Personal::with(['funcion', 'vacaciones' => fn ($consulta) => $consulta->aprobadas()])->find($conductorId);

        if (! $conductor || ! $conductor->activo || $conductor->funcion?->nombre !== 'Conductor') {
            return ['El nuevo conductor debe estar activo y tener la función de Conductor.'];
        }

        $problemas = [];
        $hoy = today()->toDateString();

        foreach ($programaciones as $programacion) {
            $desde = max($hoy, $programacion->fecha_inicio->toDateString());
            $hasta = $programacion->fecha_termino->toDateString();

            if ($desde > $hasta) {
                continue;
            }

            $feriados = Feriado::activosEntre($desde, $hasta)->map(fn (Feriado $feriado) => $feriado->fecha->toDateString())->all();
            $fechas = array_values(array_diff(Programacion::fechasDeRecoleccion($desde, $hasta, (array) $programacion->dias_semana), $feriados));

            if ($fechas === []) {
                continue;
            }

            $cual = 'la programación de '.($programacion->zona?->nombre ?? 'zona #'.$programacion->zona_id).' ('.($programacion->turno?->nombre ?? 'turno').')';

            $enVacaciones = array_filter($fechas, fn (string $fecha) => $conductor->vacaciones->contains(
                fn (Vacacion $vacacion) => $vacacion->fecha_inicio->toDateString() <= $fecha && $vacacion->fecha_fin->toDateString() >= $fecha
            ));

            if ($enVacaciones !== []) {
                $problemas[] = "{$conductor->nombre_legible} tiene vacaciones aprobadas en días de {$cual}: {$this->textoDeFechas($enVacaciones)}.";
            }

            if (! Personal::whereKey($conductorId)->conContratoVigente($fechas[0], end($fechas))->exists()) {
                $problemas[] = "{$conductor->nombre_legible} no tiene un contrato vigente que cubra {$cual} ({$this->textoDeFechas([$fechas[0], end($fechas)])}).";
            }

            $ocupado = Recorrido::where('estado', 'pendiente')
                ->whereIn('fecha_ejecucion', $fechas)
                ->where('programacion_id', '!=', $programacion->id)
                ->whereHas('programacion', fn ($consulta) => $consulta->where('turno_id', $programacion->turno_id))
                ->where(fn ($consulta) => $consulta->where('conductor_id', $conductorId)
                    ->orWhereHas('ayudantes', fn ($ayudantes) => $ayudantes->whereKey($conductorId)))
                ->orderBy('fecha_ejecucion')
                ->get()
                ->map(fn (Recorrido $recorrido) => $recorrido->fecha_ejecucion->toDateString())
                ->all();

            if ($ocupado !== []) {
                $problemas[] = "{$conductor->nombre_legible} ya está en otro recorrido del mismo turno que {$cual}: {$this->textoDeFechas($ocupado)}.";
            }
        }

        return array_values(array_unique($problemas));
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
