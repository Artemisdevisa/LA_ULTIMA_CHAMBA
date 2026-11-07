<?php

namespace App\Http\Controllers;

use App\Models\Asistencia;
use App\Models\Personal;
use App\Models\Recorrido;
use App\Models\Turno;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard del día: solo los registros en detalle (recorridos) de hoy, no la programación general.
     */
    public function index(Request $request): View
    {
        $hoy = now()->toDateString();
        $turnoId = $request->filled('turno_id') ? (int) $request->input('turno_id') : null;
        $filtroEstado = $request->input('estado');

        $consulta = Recorrido::with(['programacion.turno', 'programacion.zona', 'programacion.vehiculo', 'programacion.grupo', 'conductor', 'ayudantes'])
            ->whereDate('fecha_ejecucion', $hoy);

        if ($turnoId) {
            $consulta->whereHas('programacion', fn ($q) => $q->where('turno_id', $turnoId));
        }

        $recorridosHoy = $consulta->orderBy('programacion_id')->get();

        // Quiénes marcaron entrada hoy (presente o tardanza)
        $presentesHoy = Asistencia::entradasPresentes()
            ->whereDate('fecha', $hoy)
            ->pluck('personal_id')
            ->all();

        // Por cada día: cuántos hacen falta (lo que admite el vehículo), cuántos vinieron y cuántos faltan
        foreach ($recorridosHoy as $dia) {
            $asignados = $this->asignadosDe($dia);
            $requeridos = max($dia->programacion->vehiculo?->capacidad_ocupantes ?? 3, $asignados->count());
            $dia->cantidad_presentes = $asignados->filter(fn ($id) => in_array($id, $presentesHoy, true))->count();
            $dia->faltantes = $requeridos - $dia->cantidad_presentes;
        }

        $totalDias = $recorridosHoy->count();
        $completos = $recorridosHoy->where('faltantes', 0)->count();
        $incompletos = $totalDias - $completos;
        $personalFaltante = $recorridosHoy->sum('faltantes');

        if ($filtroEstado === 'todos') {
            $diasAtencion = $recorridosHoy;
        } elseif ($filtroEstado === 'completos') {
            $diasAtencion = $recorridosHoy->where('faltantes', 0)->values();
        } else {
            // Por defecto: solo los que requieren atención (les falta personal presente)
            $diasAtencion = $recorridosHoy->where('faltantes', '>', 0)->values();
        }

        $turnos = Turno::orderBy('hora_inicio')->get();

        return view('panel.dashboard.Index', compact(
            'hoy',
            'diasAtencion',
            'totalDias',
            'completos',
            'incompletos',
            'personalFaltante',
            'turnos',
            'turnoId',
            'filtroEstado'
        ));
    }

    /**
     * Personal del día y a quién se le puede intercambiar: solo gente de la misma función
     * (Conductor o Ayudante) que marcó asistencia hoy y no está en otro recorrido del mismo turno.
     */
    public function personalDisponible(Recorrido $recorrido): JsonResponse
    {
        $recorrido->load(['programacion.zona', 'programacion.turno', 'programacion.vehiculo', 'conductor', 'ayudantes']);
        $fecha = $recorrido->fecha_ejecucion->toDateString();

        $presentes = Asistencia::entradasPresentes()
            ->whereDate('fecha', $fecha)
            ->pluck('personal_id')
            ->all();

        $capacidadVehiculo = $recorrido->programacion->vehiculo?->capacidad_ocupantes ?? 3;

        return response()->json([
            'recorrido' => [
                'id' => $recorrido->id,
                'programacion_id' => $recorrido->programacion_id,
                'zona' => $recorrido->programacion->zona?->nombre ?? ('Zona #'.$recorrido->programacion->zona_id),
                'turno' => $recorrido->programacion->turno?->nombre ?? '—',
                'fecha' => $recorrido->fecha_ejecucion->format('d/m/Y'),
                'estado' => $recorrido->estado,
                'conductor_actual' => $recorrido->conductor ? [
                    'id' => $recorrido->conductor->id,
                    'nombre' => $recorrido->conductor->nombre_completo,
                    'presente' => in_array($recorrido->conductor->id, $presentes, true),
                ] : null,
                'ayudantes_actuales' => $recorrido->ayudantes->map(fn (Personal $ayudante): array => [
                    'id' => $ayudante->id,
                    'nombre' => $ayudante->nombre_completo,
                    'presente' => in_array($ayudante->id, $presentes, true),
                ])->values(),
                'max_ayudantes' => max(1, $capacidadVehiculo - 1),
            ],
            'conductores_disponibles' => $this->disponibles($recorrido, 'Conductor', $presentes)->values(),
            'ayudantes_disponibles' => $this->disponibles($recorrido, 'Ayudante', $presentes)->values(),
        ]);
    }

    /**
     * Intercambia el personal de este día. Solo cambia el registro en detalle (el recorrido),
     * la programación general queda igual.
     */
    public function asignarPersonal(Request $request, Recorrido $recorrido): JsonResponse
    {
        $recorrido->load(['programacion.vehiculo', 'conductor', 'ayudantes']);

        if ($recorrido->estado !== 'pendiente') {
            return response()->json([
                'success' => false,
                'errores' => ['Este recorrido ya se inició: su personal ya no se puede cambiar.'],
            ], 422);
        }

        $datos = $request->validate([
            'conductor_id' => ['nullable', 'integer'],
            'ayudantes' => ['nullable', 'array'],
            'ayudantes.*' => ['integer'],
        ]);

        $presentes = Asistencia::entradasPresentes()
            ->whereDate('fecha', $recorrido->fecha_ejecucion->toDateString())
            ->pluck('personal_id')
            ->all();

        $conductorId = $datos['conductor_id'] ?? null;
        $ayudantesIds = array_values(array_unique(array_map('intval', $datos['ayudantes'] ?? [])));

        // Se puede dejar a quien ya estaba, o elegir a alguien de la lista de disponibles (misma función y con asistencia)
        $conductoresPermitidos = $this->disponibles($recorrido, 'Conductor', $presentes)->pluck('id')->push($recorrido->conductor_id)->filter()->all();
        $ayudantesPermitidos = $this->disponibles($recorrido, 'Ayudante', $presentes)->pluck('id')->merge($recorrido->ayudantes->pluck('id'))->all();

        $errores = [];

        if ($conductorId && ! in_array($conductorId, $conductoresPermitidos, true)) {
            $errores[] = 'El conductor elegido no es Conductor, no marcó asistencia hoy o ya está en otro recorrido de este turno.';
        }

        foreach ($ayudantesIds as $ayudanteId) {
            if (! in_array($ayudanteId, $ayudantesPermitidos, true)) {
                $errores[] = 'Uno de los ayudantes elegidos no es Ayudante, no marcó asistencia hoy o ya está en otro recorrido de este turno.';
                break;
            }
        }

        if ($conductorId && in_array($conductorId, $ayudantesIds, true)) {
            $errores[] = 'El conductor no puede ser también ayudante.';
        }

        $maxAyudantes = max(1, ($recorrido->programacion->vehiculo?->capacidad_ocupantes ?? 3) - 1);
        if (count($ayudantesIds) > $maxAyudantes) {
            $errores[] = "El vehículo solo admite {$maxAyudantes} ayudantes.";
        }

        if ($errores !== []) {
            return response()->json(['success' => false, 'errores' => $errores], 422);
        }

        DB::transaction(function () use ($recorrido, $conductorId, $ayudantesIds) {
            $antes = [
                'Conductor' => $recorrido->conductor?->nombre_completo ?? '—',
                'Ayudantes' => $recorrido->ayudantes->map->nombre_completo->sort()->implode(', ') ?: '—',
            ];

            $recorrido->update(['conductor_id' => $conductorId]);
            $recorrido->ayudantes()->sync($ayudantesIds);
            $recorrido->unsetRelations()->load(['conductor', 'ayudantes']);

            $despues = [
                'Conductor' => $recorrido->conductor?->nombre_completo ?? '—',
                'Ayudantes' => $recorrido->ayudantes->map->nombre_completo->sort()->implode(', ') ?: '—',
            ];

            $cambios = [];
            foreach ($despues as $campo => $valor) {
                if ($antes[$campo] !== $valor) {
                    $cambios[$campo] = ['antes' => $antes[$campo], 'despues' => $valor];
                }
            }

            if ($cambios !== []) {
                $recorrido->programacion->registrarHistorial(
                    'modificada',
                    'Intercambio de personal del día '.$recorrido->fecha_ejecucion->format('d/m/Y').' desde el Dashboard.',
                    $cambios
                );
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Personal del día actualizado correctamente.',
        ]);
    }

    /**
     * IDs del conductor y los ayudantes de un día.
     *
     * @return Collection<int, int>
     */
    private function asignadosDe(Recorrido $recorrido): Collection
    {
        return $recorrido->ayudantes->pluck('id')->push($recorrido->conductor_id)->filter()->values();
    }

    /**
     * Personal activo con esa función, con asistencia marcada ese día y que no esté en otro
     * recorrido del mismo día y turno.
     *
     * @param  array<int, int>  $presentes
     * @return Collection<int, array{id: int, nombre_completo: string, dni: string}>
     */
    private function disponibles(Recorrido $recorrido, string $funcion, array $presentes): Collection
    {
        $ocupados = Recorrido::with('ayudantes')
            ->where('id', '!=', $recorrido->id)
            ->whereDate('fecha_ejecucion', $recorrido->fecha_ejecucion->toDateString())
            ->whereHas('programacion', fn ($q) => $q->where('turno_id', $recorrido->programacion->turno_id))
            ->get()
            ->flatMap(fn (Recorrido $otro) => $this->asignadosDe($otro))
            ->all();

        return Personal::where('activo', true)
            ->whereHas('funcion', fn ($q) => $q->where('nombre', $funcion))
            ->whereIn('id', $presentes)
            ->whereNotIn('id', $ocupados)
            ->ordenado()
            ->get()
            ->map(fn (Personal $persona): array => [
                'id' => $persona->id,
                'nombre_completo' => $persona->nombre_completo,
                'dni' => $persona->dni,
            ]);
    }
}
