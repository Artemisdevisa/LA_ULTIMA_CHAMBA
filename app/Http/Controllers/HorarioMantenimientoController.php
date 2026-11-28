<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\HorarioMantenimiento;
use App\Models\Mantenimiento;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Vehiculo;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HorarioMantenimientoController extends Controller
{
    use RespondeTabla;

    /**
     * Lista los horarios del mantenimiento.
     */
    public function index(Request $request, Mantenimiento $mantenimiento): View|JsonResponse
    {
        if ($request->expectsJson()) {
            $horarios = $mantenimiento->horarios()->with(['vehiculo', 'responsable'])->withCount('dias')
                ->withExists(['dias as bloqueado' => fn ($dias) => $dias->conTrabajo()])
                ->orderBy('dia_semana')->orderBy('hora_inicio')->get();

            return response()->json([
                'data' => $horarios->map(fn (HorarioMantenimiento $horario): array => [
                    'id' => $horario->id,
                    'vehiculo_id' => $horario->vehiculo_id,
                    'responsable_id' => $horario->responsable_id,
                    'tipo' => $horario->tipo,
                    'dia_semana' => $horario->dia_semana,
                    'hora_inicio' => substr($horario->hora_inicio, 0, 5),
                    'hora_fin' => substr($horario->hora_fin, 0, 5),
                    'nombre' => HorarioMantenimiento::DIAS[$horario->dia_semana].' - '.($horario->vehiculo?->nombre ?? ''),
                    'dia' => [
                        'mostrar' => HorarioMantenimiento::DIAS[$horario->dia_semana],
                        'ordenar' => $horario->dia_semana,
                    ],
                    'vehiculo' => $horario->vehiculo ? $horario->vehiculo->nombre.' ('.$horario->vehiculo->placa.')' : '',
                    'responsable' => $horario->responsable?->nombre_legible ?? '',
                    'tipo_texto' => HorarioMantenimiento::TIPOS[$horario->tipo] ?? $horario->tipo,
                    'inicio' => Carbon::parse($horario->hora_inicio)->format('h:i a'),
                    'fin' => Carbon::parse($horario->hora_fin)->format('h:i a'),
                    'dias_count' => $horario->dias_count,
                    'bloqueado' => $horario->bloqueado,
                    'dias_url' => route('panel.vehiculos.horarios-mantenimiento.dias', $horario),
                    'actualizar_url' => route('panel.vehiculos.horarios-mantenimiento.update', $horario),
                    'eliminar_url' => route('panel.vehiculos.horarios-mantenimiento.destroy', $horario),
                ]),
            ]);
        }

        return view('panel.vehiculos.mantenimientos.Horarios', [
            'mantenimiento' => $mantenimiento,
            'vehiculos' => Vehiculo::where('estado', true)->orderBy('nombre')->get(),
            'responsables' => $this->responsables(),
        ]);
    }

    /**
     * Registra un horario y genera sus días.
     */
    public function store(Request $request, Mantenimiento $mantenimiento): RedirectResponse|JsonResponse
    {
        $datos = $this->datosValidados($request, $mantenimiento);

        DB::transaction(function () use ($mantenimiento, $datos) {
            $mantenimiento->horarios()->create($datos)->generarDias();
        });

        return $this->responderPanel($request, 'Horario registrado y días generados correctamente.', null, 201);
    }

    /**
     * Actualiza el horario y regenera sus días.
     */
    public function update(Request $request, HorarioMantenimiento $horario): RedirectResponse|JsonResponse
    {
        $datos = $this->datosValidados($request, $horario->mantenimiento, $horario);

        DB::transaction(function () use ($horario, $datos) {
            $horario->update($datos);
            $horario->generarDias();
        });

        return $this->responderPanel($request, 'Horario actualizado correctamente.');
    }

    /**
     * Elimina el horario con sus días.
     */
    public function destroy(Request $request, HorarioMantenimiento $horario): RedirectResponse|JsonResponse
    {
        $diasConTrabajo = $horario->dias()->conTrabajo()->count();

        if ($diasConTrabajo > 0) {
            return $this->responderPanel($request, "No se puede eliminar: tiene {$diasConTrabajo} día(s) con imagen o marcados como realizados.", null, 422);
        }

        DB::transaction(function () use ($horario) {
            $horario->dias->each->delete();
            $horario->delete();
        });

        return $this->responderPanel($request, 'Horario y sus días eliminados correctamente.');
    }

    /**
     * Conductores y ayudantes activos.
     *
     * @return Collection<int, Personal>
     */
    private function responsables(): Collection
    {
        return Personal::with('funcion')
            ->where('activo', true)
            ->whereHas('funcion', fn ($funcion) => $funcion->whereIn('nombre', ['Conductor', 'Ayudante']))
            ->ordenado()
            ->get();
    }

    /**
     * Reglas compartidas por el registro y la edición.
     *
     * @return array<string, mixed>
     */
    private function datosValidados(Request $request, Mantenimiento $mantenimiento, ?HorarioMantenimiento $horario = null): array
    {
        $datos = $request->validate([
            'vehiculo_id' => ['required', 'integer', Rule::exists('vehicle', 'id')->where('estado', true)],
            'tipo' => ['required', Rule::in(array_keys(HorarioMantenimiento::TIPOS))],
            'dia_semana' => ['required', 'integer', Rule::in(array_keys(HorarioMantenimiento::DIAS))],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'responsable_id' => ['required', 'integer', Rule::in($this->responsables()->pluck('id'))],
        ], [
            'vehiculo_id.exists' => 'El vehículo debe estar activo.',
            'hora_fin.after' => 'La hora de inicio debe ser menor que la hora de fin.',
            'responsable_id.in' => 'El responsable debe ser un conductor o ayudante activo.',
        ]);

        $dia = HorarioMantenimiento::DIAS[$datos['dia_semana']];

        $fechas = $mantenimiento->fechasDelDia((int) $datos['dia_semana']);

        if ($fechas === []) {
            throw ValidationException::withMessages([
                'dia_semana' => "Entre las fechas del mantenimiento no hay ningún {$dia}.",
            ]);
        }

        // valida el personal libre para esos dias

        $motivo = Personal::find($datos['responsable_id'])->motivoNoDisponibleEn($fechas);

        if ($motivo) {
            throw ValidationException::withMessages(['responsable_id' => $motivo]);
        }

        if ($horario && $this->cambiaAlgo($horario, $datos) && $horario->dias()->conTrabajo()->exists()) {
            throw ValidationException::withMessages([
                'vehiculo_id' => 'No se puede editar: este horario ya tiene días con imagen o realizados.',
            ]);
        }

        $consulta = HorarioMantenimiento::with('mantenimiento')
            ->where('dia_semana', $datos['dia_semana'])
            ->where(fn ($otro) => $otro
                ->where('vehiculo_id', $datos['vehiculo_id'])
                ->orWhere('responsable_id', $datos['responsable_id']))
            ->where('hora_inicio', '<', $datos['hora_fin'])
            ->where('hora_fin', '>', $datos['hora_inicio'])
            ->whereHas('mantenimiento', fn ($otro) => $otro
                ->where('fecha_inicio', '<=', $mantenimiento->fecha_fin)
                ->where('fecha_fin', '>=', $mantenimiento->fecha_inicio));

        if ($horario) {
            $consulta->where('id', '!=', $horario->id);
        }

        $cruce = $consulta->first();

        if ($cruce) {
            $desde = Carbon::parse($cruce->hora_inicio)->format('h:i a');
            $hasta = Carbon::parse($cruce->hora_fin)->format('h:i a');
            $motivo = (int) $cruce->vehiculo_id === (int) $datos['vehiculo_id'] ? 'el mismo vehículo' : 'el mismo responsable';

            throw ValidationException::withMessages([
                'hora_inicio' => "Se cruza con otro horario con {$motivo}: {$dia} de {$desde} a {$hasta} ({$cruce->mantenimiento->nombre}).",
            ]);
        }

        $this->validarSinSolapeConProgramacion($datos, $mantenimiento, $dia);

        return $datos;
    }

    /**
     * Ni el vehículo ni el responsable (como conductor o ayudante) pueden tener una Programación
     * activa ese mismo día de la semana y horas cruzadas: ya estarían ocupados recolectando.
     */
    private function validarSinSolapeConProgramacion(array $datos, Mantenimiento $mantenimiento, string $dia): void
    {
        $horaInicio = $datos['hora_inicio'].':00';
        $horaFin = $datos['hora_fin'].':00';

        $conflicto = Programacion::with(['zona', 'turno'])
            ->whereJsonContains('dias_semana', $dia)
            ->where('fecha_inicio', '<=', $mantenimiento->fecha_fin)
            ->where('fecha_termino', '>=', $mantenimiento->fecha_inicio)
            ->whereHas('turno', fn ($turno) => $turno
                ->where('hora_inicio', '<', $horaFin)
                ->where('hora_fin', '>', $horaInicio))
            ->where(fn ($otro) => $otro
                ->where('vehiculo_id', $datos['vehiculo_id'])
                ->orWhere('conductor_id', $datos['responsable_id'])
                ->orWhereHas('ayudantes', fn ($ayudantes) => $ayudantes->where('personal.id', $datos['responsable_id'])))
            ->first();

        if ($conflicto) {
            $motivo = (int) $conflicto->vehiculo_id === (int) $datos['vehiculo_id'] ? 'el vehículo' : 'el responsable';

            throw ValidationException::withMessages([
                'hora_inicio' => "Se cruza con la Programación de la zona \"{$conflicto->zona?->nombre}\" ({$dia}, turno {$conflicto->turno?->nombre}): {$motivo} ya está ocupado ahí.",
            ]);
        }
    }

    /**
     * Indica si los datos enviados son distintos a los guardados en el horario.
     *
     * @param  array<string, mixed>  $datos
     */
    private function cambiaAlgo(HorarioMantenimiento $horario, array $datos): bool
    {
        return (int) $datos['vehiculo_id'] !== (int) $horario->vehiculo_id
            || (int) $datos['responsable_id'] !== (int) $horario->responsable_id
            || $datos['tipo'] !== $horario->tipo
            || (int) $datos['dia_semana'] !== (int) $horario->dia_semana
            || $datos['hora_inicio'] !== substr($horario->hora_inicio, 0, 5)
            || $datos['hora_fin'] !== substr($horario->hora_fin, 0, 5);
    }
}
