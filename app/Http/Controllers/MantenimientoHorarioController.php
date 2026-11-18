<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\Funcion;
use App\Models\Mantenimiento;
use App\Models\MantenimientoDia;
use App\Models\MantenimientoHorario;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Vehiculo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MantenimientoHorarioController extends Controller
{
    use RespondeTabla;

    public function index(Request $request, Mantenimiento $mantenimiento): View|JsonResponse
    {
        if ($request->expectsJson()) {
            $filas = $mantenimiento->horarios()
                ->with(['vehiculo', 'responsable'])
                ->withCount('dias')
                ->get()

                ->sort(fn (MantenimientoHorario $a, MantenimientoHorario $b) => [array_search($a->dia_semana, Programacion::DIAS_SEMANA, true), $a->hora_inicio]
                    <=> [array_search($b->dia_semana, Programacion::DIAS_SEMANA, true), $b->hora_inicio])
                ->map(fn (MantenimientoHorario $horario): array => $this->fila($horario))
                ->values();

            return response()->json(['data' => $filas]);
        }

        return view('panel.vehiculos.mantenimiento.Horarios', [
            'mantenimiento' => $mantenimiento,

            'vehiculos' => Vehiculo::where('estado', true)->orderBy('placa')->get(['id', 'placa', 'nombre']),
            'responsables' => MantenimientoHorario::responsablesDisponibles($mantenimiento),
            'tipos' => MantenimientoHorario::TIPOS,
            'dias' => Programacion::DIAS_SEMANA,
        ]);
    }

    public function store(Request $request, Mantenimiento $mantenimiento): RedirectResponse|JsonResponse
    {
        $datos = $request->validate($this->reglas(), $this->mensajes());
        $this->validarHorario($mantenimiento, $datos);

        $horario = DB::transaction(function () use ($mantenimiento, $datos) {
            $horario = $mantenimiento->horarios()->create($datos);
            $horario->setRelation('mantenimiento', $mantenimiento);
            $horario->sincronizarDias();

            return $horario;
        });

        return $this->responderPanel(
            $request,
            "Horario registrado correctamente. Se generaron {$horario->dias()->count()} días.",
            null,
            201,
        );
    }

    public function update(Request $request, MantenimientoHorario $horario): RedirectResponse|JsonResponse
    {
        $datos = $request->validate($this->reglas(), $this->mensajes());
        $mantenimiento = $horario->mantenimiento;
        $this->validarHorario($mantenimiento, $datos, $horario);

        DB::transaction(function () use ($horario, $datos) {
            $horario->update($datos);
            $horario->sincronizarDias();
        });

        return $this->responderPanel($request, 'Horario actualizado correctamente.', null);
    }

    public function destroy(Request $request, MantenimientoHorario $horario): RedirectResponse|JsonResponse
    {
        if ($horario->dias()->where('estado', MantenimientoDia::REALIZADO)->exists()) {
            return $this->responderPanel($request, 'No se puede eliminar: este horario ya tiene días de mantenimiento realizados.', null, 422);
        }

        $cantidad = $horario->dias()->count();

        DB::transaction(function () use ($horario) {
            Storage::disk('public')->delete($horario->dias()->whereNotNull('imagen')->pluck('imagen')->all());
            $horario->delete();
        });

        return $this->responderPanel($request, "Horario eliminado correctamente, junto con sus {$cantidad} días.", null);
    }

    private function reglas(): array
    {
        return [
            'vehiculo_id' => ['required', Rule::exists('vehicle', 'id')->where('estado', true)],
            'tipo' => ['required', Rule::in(array_keys(MantenimientoHorario::TIPOS))],
            'dia_semana' => ['required', Rule::in(Programacion::DIAS_SEMANA)],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'responsable_id' => ['required', Rule::exists('personal', 'id')->where('activo', true)->whereNull('deleted_at')->whereIn('funcion_id', Funcion::whereIn('nombre', MantenimientoHorario::FUNCIONES_RESPONSABLE)->pluck('id'))],
        ];
    }

    private function mensajes(): array
    {
        return [
            'vehiculo_id.required' => 'Elige un vehículo.',
            'vehiculo_id.exists' => 'Elige un vehículo activo de la lista.',
            'tipo.required' => 'Elige el tipo de mantenimiento.',
            'dia_semana.required' => 'Elige el día de la semana.',
            'hora_inicio.required' => 'Indica la hora de inicio.',
            'hora_fin.required' => 'Indica la hora de fin.',
            'hora_fin.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
            'responsable_id.required' => 'Elige un responsable.',
            'responsable_id.exists' => 'El responsable debe ser un conductor o ayudante activo de la lista.',
        ];
    }

    private function validarHorario(Mantenimiento $mantenimiento, array $datos, ?MantenimientoHorario $horario = null): void
    {
        $dias = MantenimientoHorario::fechasDelDia($datos['dia_semana'], $mantenimiento->fecha_inicio->toDateString(), $mantenimiento->fecha_fin->toDateString());

        if ($dias === []) {
            throw ValidationException::withMessages([
                'dia_semana' => "El mantenimiento no tiene ningún {$datos['dia_semana']} entre sus fechas, así que no generaría días.",
            ]);
        }

        $choque = $mantenimiento->horarios()
            ->with('vehiculo')
            ->where('vehiculo_id', $datos['vehiculo_id'])
            ->where('dia_semana', $datos['dia_semana'])
            ->when($horario, fn ($consulta) => $consulta->where('id', '!=', $horario->id))
            ->get()
            ->first(fn (MantenimientoHorario $otro) => MantenimientoHorario::seSolapan($datos['hora_inicio'], $datos['hora_fin'], $otro->hora_inicio, $otro->hora_fin));

        if ($choque) {
            $tipo = MantenimientoHorario::TIPOS[$choque->tipo];

            throw ValidationException::withMessages([
                'hora_inicio' => "El vehículo {$choque->vehiculo->placa} ya tiene un mantenimiento ({$tipo}) el {$choque->dia_semana} de ".substr($choque->hora_inicio, 0, 5).' a '.substr($choque->hora_fin, 0, 5).'.',
            ]);
        }

        $choqueResponsable = $mantenimiento->horarios()
            ->with('vehiculo')
            ->where('responsable_id', $datos['responsable_id'])
            ->where('dia_semana', $datos['dia_semana'])
            ->when($horario, fn ($consulta) => $consulta->where('id', '!=', $horario->id))
            ->get()
            ->first(fn (MantenimientoHorario $otro) => MantenimientoHorario::seSolapan($datos['hora_inicio'], $datos['hora_fin'], $otro->hora_inicio, $otro->hora_fin));

        if ($choqueResponsable) {
            $nombre = Personal::withTrashed()->find($datos['responsable_id'])->nombre_completo;

            throw ValidationException::withMessages([
                'responsable_id' => "{$nombre} ya es responsable del vehículo {$choqueResponsable->vehiculo->placa} el {$choqueResponsable->dia_semana} de ".substr($choqueResponsable->hora_inicio, 0, 5).' a '.substr($choqueResponsable->hora_fin, 0, 5).'.',
            ]);
        }

        if ($errorResponsable = MantenimientoHorario::errorDeResponsable((int) $datos['responsable_id'], $datos['dia_semana'], $mantenimiento)) {
            throw ValidationException::withMessages(['responsable_id' => $errorResponsable]);
        }

        if ($horario && $horario->dia_semana !== $datos['dia_semana'] && $horario->dias()->where('estado', MantenimientoDia::REALIZADO)->exists()) {
            throw ValidationException::withMessages([
                'dia_semana' => 'No se puede cambiar el día de la semana: este horario ya tiene días realizados.',
            ]);
        }
    }

    private function fila(MantenimientoHorario $horario): array
    {
        return [
            'id' => $horario->id,

            'nombre' => "el horario {$horario->dia_semana} · {$horario->vehiculo->placa} y sus {$horario->dias_count} días generados",
            'vehiculo_id' => $horario->vehiculo_id,
            'vehiculo' => $horario->vehiculo->placa,
            'responsable_id' => $horario->responsable_id,
            'responsable' => $horario->responsable->nombre_completo,
            'tipo' => $horario->tipo,
            'tipo_texto' => MantenimientoHorario::TIPOS[$horario->tipo],
            'dia_semana' => $horario->dia_semana,
            'hora_inicio' => substr($horario->hora_inicio, 0, 5),
            'hora_fin' => substr($horario->hora_fin, 0, 5),
            'dias_count' => $horario->dias_count,
            'dias_url' => route('panel.vehiculos.mantenimientos.dias.index', $horario),
            'actualizar_url' => route('panel.vehiculos.mantenimientos.horarios.update', $horario),
            'eliminar_url' => route('panel.vehiculos.mantenimientos.horarios.destroy', $horario),
        ];
    }
}
