<?php

namespace App\Http\Controllers;

use App\Models\Asistencia;
use App\Models\Contrato;
use App\Models\Feriado;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Turno;
use App\Models\Vacacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard general de programaciones con KPIs, filtros y atención de personal faltante.
     */
    public function index(Request $request): View
    {
        $fecha = $request->input('fecha');
        $turnoId = $request->filled('turno_id') ? (int) $request->input('turno_id') : null;
        $filtroEstado = $request->input('estado');

        // Consulta base para aplicar filtros seleccionados
        $consultaBase = Programacion::query();

        if ($fecha) {
            $consultaBase->whereDate('fecha_inicio', '<=', $fecha)
                ->whereDate('fecha_termino', '>=', $fecha);
        }

        if ($turnoId) {
            $consultaBase->where('turno_id', $turnoId);
        }

        // 4 Métricas de Tarjetas Superiores
        $totalProgramaciones = (clone $consultaBase)->count();

        $completadas = (clone $consultaBase)
            ->whereIn('estado', [Programacion::ESTADO_FINALIZADA, 'completado'])
            ->count();

        $incompletas = (clone $consultaBase)
            ->whereIn('estado', [Programacion::ESTADO_PENDIENTE, Programacion::ESTADO_REPROGRAMADO])
            ->count();

        $personalFaltante = (clone $consultaBase)
            ->where(function ($q) {
                $q->whereNull('conductor_id')
                    ->orWhereDoesntHave('ayudantes');
            })
            ->count();

        // Consulta de la lista: Programaciones Incompletas o con Personal Faltante
        $consultaLista = (clone $consultaBase)
            ->with(['conductor.funcion', 'ayudantes.funcion', 'turno', 'zona', 'vehiculo.modelo', 'grupo']);

        if ($filtroEstado === 'faltante') {
            $consultaLista->where(function ($q) {
                $q->whereNull('conductor_id')
                    ->orWhereDoesntHave('ayudantes');
            });
        } elseif ($filtroEstado === 'reprogramado') {
            $consultaLista->where('estado', Programacion::ESTADO_REPROGRAMADO);
        } elseif ($filtroEstado === 'pendiente') {
            $consultaLista->where('estado', Programacion::ESTADO_PENDIENTE);
        } elseif ($filtroEstado === 'completado') {
            $consultaLista->whereIn('estado', [Programacion::ESTADO_FINALIZADA, 'completado']);
        } else {
            // Por defecto: mostrar las que requieren atención (incompletas o con personal faltante)
            $consultaLista->where(function ($q) {
                $q->whereIn('estado', [Programacion::ESTADO_PENDIENTE, Programacion::ESTADO_REPROGRAMADO])
                    ->orWhereNull('conductor_id')
                    ->orWhereDoesntHave('ayudantes');
            });
        }

        /** @var LengthAwarePaginator<Programacion> $programacionesAtencion */
        $programacionesAtencion = $consultaLista
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        // Presentes de las tarjetas: personal con entrada marcada (presente o tardanza) en la fecha consultada
        $fechaAsistencia = $fecha ?: now()->toDateString();
        $personalEnPantalla = $programacionesAtencion->getCollection()
            ->flatMap(fn (Programacion $prog) => $prog->ayudantes->pluck('id')->push($prog->conductor_id))
            ->filter()
            ->unique();
        $presentesIds = Asistencia::entradasPresentes()
            ->whereDate('fecha', $fechaAsistencia)
            ->whereIn('personal_id', $personalEnPantalla)
            ->pluck('personal_id')
            ->all();

        $turnos = Turno::orderBy('hora_inicio')->get();

        return view('panel.dashboard.Index', compact(
            'fechaAsistencia',
            'presentesIds',
            'totalProgramaciones',
            'completadas',
            'incompletas',
            'personalFaltante',
            'programacionesAtencion',
            'turnos',
            'fecha',
            'turnoId',
            'filtroEstado'
        ));
    }

    /**
     * Consulta el personal disponible para asignar a una programación específica con falta de personal.
     */
    public function personalDisponible(Programacion $programacion): JsonResponse
    {
        $programacion->load(['zona', 'turno', 'conductor', 'ayudantes', 'vehiculo']);

        $dias = (array) $programacion->dias_semana;
        $inicio = $programacion->fecha_inicio->toDateString();
        $fin = $programacion->fecha_termino->toDateString();
        $fechasEfectivas = $this->diasEfectivos($inicio, $fin, $dias);

        $turnoId = (int) $programacion->turno_id;

        // Conductores disponibles
        $conductoresDisponibles = Personal::where('activo', true)
            ->whereHas('funcion', fn ($q) => $q->where('nombre', 'Conductor'))
            ->get()
            ->filter(fn (Personal $p) => $this->estaDisponiblePara($p, $fechasEfectivas, $turnoId, $programacion->id))
            ->map(fn (Personal $p) => [
                'id' => $p->id,
                'nombre_completo' => $p->nombre_completo,
                'numero_documento' => $p->numero_documento ?? '—',
            ])
            ->values();

        // Ayudantes disponibles
        $ayudantesDisponibles = Personal::where('activo', true)
            ->whereHas('funcion', fn ($q) => $q->where('nombre', 'Ayudante'))
            ->get()
            ->filter(fn (Personal $p) => $this->estaDisponiblePara($p, $fechasEfectivas, $turnoId, $programacion->id))
            ->map(fn (Personal $p) => [
                'id' => $p->id,
                'nombre_completo' => $p->nombre_completo,
                'numero_documento' => $p->numero_documento ?? '—',
            ])
            ->values();

        $capacidadVehiculo = $programacion->vehiculo?->capacidad_ocupantes ?? 3;
        $maxAyudantes = max(1, $capacidadVehiculo - 1);

        return response()->json([
            'programacion' => [
                'id' => $programacion->id,
                'zona' => $programacion->zona?->nombre ?? ('Zona #'.$programacion->zona_id),
                'turno' => $programacion->turno?->nombre ?? '—',
                'fechas' => $programacion->fecha_inicio->format('d/m/Y').' al '.$programacion->fecha_termino->format('d/m/Y'),
                'dias_semana' => is_array($programacion->dias_semana) ? implode(', ', $programacion->dias_semana) : $programacion->dias_semana,
                'conductor_actual' => $programacion->conductor ? [
                    'id' => $programacion->conductor->id,
                    'nombre' => $programacion->conductor->nombre_completo,
                ] : null,
                'ayudantes_actuales' => $programacion->ayudantes->map(fn ($a) => [
                    'id' => $a->id,
                    'nombre' => $a->nombre_completo,
                ])->values(),
                'falta_conductor' => is_null($programacion->conductor_id),
                'falta_ayudantes' => $programacion->ayudantes->isEmpty(),
                'max_ayudantes' => $maxAyudantes,
            ],
            'conductores_disponibles' => $conductoresDisponibles,
            'ayudantes_disponibles' => $ayudantesDisponibles,
        ]);
    }

    /**
     * Asigna el personal faltante a una programación desde el Dashboard.
     */
    public function asignarPersonal(Request $request, Programacion $programacion): JsonResponse
    {
        $validador = Validator::make($request->all(), [
            'conductor_id' => ['nullable', 'integer', 'exists:personal,id'],
            'ayudantes' => ['nullable', 'array'],
            'ayudantes.*' => ['integer', 'exists:personal,id'],
        ]);

        if ($validador->fails()) {
            return response()->json([
                'success' => false,
                'errores' => $validador->errors()->all(),
            ], 422);
        }

        $conductorId = $request->filled('conductor_id') ? (int) $request->input('conductor_id') : $programacion->conductor_id;
        $ayudantesIds = $request->has('ayudantes')
            ? array_values(array_map('intval', array_filter((array) $request->input('ayudantes'))))
            : $programacion->ayudantes->pluck('id')->all();

        // Validar no duplicidad
        if ($conductorId && in_array($conductorId, $ayudantesIds, true)) {
            return response()->json([
                'success' => false,
                'errores' => ['El conductor no puede ser seleccionado también como ayudante.'],
            ], 422);
        }

        if (count($ayudantesIds) !== count(array_unique($ayudantesIds))) {
            return response()->json([
                'success' => false,
                'errores' => ['No se puede repetir el mismo ayudante en la programación.'],
            ], 422);
        }

        DB::transaction(function () use ($programacion, $conductorId, $ayudantesIds) {
            $antes = $programacion->resumenParaHistorial();

            $programacion->conductor_id = $conductorId;
            $programacion->save();

            $programacion->ayudantes()->sync($ayudantesIds);

            // Si tiene recorridos pendientes o futuros, actualizar su personal
            if ($programacion->recorridos()->exists()) {
                $programacion->generarDias(now()->toDateString());
            }

            $despues = $programacion->resumenParaHistorial();
            $diferencias = Programacion::diferencias($antes, $despues);

            $programacion->registrarHistorial(
                'modificada',
                'Asignación de personal faltante completada desde el Dashboard.',
                $diferencias
            );
        });

        return response()->json([
            'success' => true,
            'message' => 'Personal asignado correctamente a la programación #'.$programacion->id.'.',
        ]);
    }

    /**
     * Días efectivos de recolección excluyendo feriados.
     *
     * @param  array<int, string>  $dias
     * @return array<int, string>
     */
    private function diasEfectivos(string $inicio, string $fin, array $dias): array
    {
        $fechas = Programacion::fechasDeRecoleccion($inicio, $fin, $dias);
        $feriados = Feriado::activosEntre($inicio, $fin)->pluck('fecha')->map(fn ($f) => $f->toDateString())->all();

        return array_values(array_diff($fechas, $feriados));
    }

    /**
     * Verifica si una persona está disponible en un conjunto de fechas para un turno.
     *
     * @param  array<int, string>  $fechas
     */
    private function estaDisponiblePara(Personal $personal, array $fechas, int $turnoId, int $programacionActualId): bool
    {
        if ($fechas === []) {
            return true;
        }

        // 1. Verificar contratos activos que cubran todas las fechas
        $contratos = $personal->contratos()->where('activo', true)->get();
        foreach ($fechas as $fecha) {
            $cubierto = $contratos->contains(function (Contrato $c) use ($fecha) {
                return $c->fecha_inicio->toDateString() <= $fecha
                    && ($c->fecha_termino === null || $c->fecha_termino->toDateString() >= $fecha);
            });

            if (! $cubierto) {
                return false;
            }
        }

        // 2. Verificar vacaciones aprobadas
        $tieneVacaciones = $personal->vacaciones()
            ->where('estado', Vacacion::ESTADO_APROBADO)
            ->where(function ($q) use ($fechas) {
                foreach ($fechas as $f) {
                    $q->orWhere(fn ($sub) => $sub->whereDate('fecha_inicio', '<=', $f)->whereDate('fecha_fin', '>=', $f));
                }
            })
            ->exists();

        if ($tieneVacaciones) {
            return false;
        }

        // 3. Verificar que no esté en otra programación en el mismo turno
        $fechaMin = min($fechas);
        $fechaMax = max($fechas);

        $superpuestas = Programacion::where('estado', '!=', Programacion::ESTADO_FINALIZADA)
            ->where('id', '!=', $programacionActualId)
            ->where('turno_id', $turnoId)
            ->whereDate('fecha_inicio', '<=', $fechaMax)
            ->whereDate('fecha_termino', '>=', $fechaMin)
            ->where(function ($q) use ($personal) {
                $q->where('conductor_id', $personal->id)
                    ->orWhereHas('ayudantes', fn ($sub) => $sub->where('personal_id', $personal->id));
            })
            ->exists();

        return ! $superpuestas;
    }
}
