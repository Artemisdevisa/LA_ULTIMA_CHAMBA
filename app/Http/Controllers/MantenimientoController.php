<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\HorarioMantenimiento;
use App\Models\Mantenimiento;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MantenimientoController extends Controller
{
    use RespondeTabla;

    /**
     * Lista los mantenimientos.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'data' => Mantenimiento::withCount('horarios')->orderByDesc('fecha_inicio')->get()->map(fn (Mantenimiento $mantenimiento): array => [
                    'id' => $mantenimiento->id,
                    'nombre' => $mantenimiento->nombre,
                    'fecha_inicio' => $mantenimiento->fecha_inicio->toDateString(),
                    'fecha_fin' => $mantenimiento->fecha_fin->toDateString(),
                    'inicio' => [
                        'mostrar' => $mantenimiento->fecha_inicio->format('d/m/Y'),
                        'ordenar' => $mantenimiento->fecha_inicio->getTimestamp(),
                    ],
                    'fin' => [
                        'mostrar' => $mantenimiento->fecha_fin->format('d/m/Y'),
                        'ordenar' => $mantenimiento->fecha_fin->getTimestamp(),
                    ],
                    'horarios_count' => $mantenimiento->horarios_count,
                    'inicio_bloqueado' => $mantenimiento->diasConTrabajo() > 0,
                    'horarios_url' => route('panel.vehiculos.mantenimientos.horarios', $mantenimiento),
                    'actualizar_url' => route('panel.vehiculos.mantenimientos.update', $mantenimiento),
                    'eliminar_url' => route('panel.vehiculos.mantenimientos.destroy', $mantenimiento),
                ]),
            ]);
        }

        return view('panel.vehiculos.mantenimientos.Index');
    }

    /**
     * Registra un mantenimiento nuevo.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        Mantenimiento::create($this->datosValidados($request));

        return $this->responderPanel($request, 'Mantenimiento registrado correctamente.', 'panel.vehiculos.mantenimientos', 201);
    }

    /**
     * Actualiza el mantenimiento y regenera los días si cambian sus fechas.
     */
    public function update(Request $request, Mantenimiento $mantenimiento): RedirectResponse|JsonResponse
    {
        $mantenimiento->update($this->datosValidados($request, $mantenimiento));

        if ($mantenimiento->wasChanged(['fecha_inicio', 'fecha_fin'])) {
            $mantenimiento->horarios->each(fn (HorarioMantenimiento $horario) => $horario->generarDias());
        }

        return $this->responderPanel($request, 'Mantenimiento actualizado correctamente.', 'panel.vehiculos.mantenimientos');
    }

    /**
     * Elimina el mantenimiento con sus horarios y días.
     */
    public function destroy(Request $request, Mantenimiento $mantenimiento): RedirectResponse|JsonResponse
    {
        $diasConTrabajo = $mantenimiento->diasConTrabajo();

        if ($diasConTrabajo > 0) {
            return $this->responderPanel($request, "No se puede eliminar: tiene {$diasConTrabajo} día(s) con imagen o marcados como realizados.", 'panel.vehiculos.mantenimientos', 422);
        }

        DB::transaction(function () use ($mantenimiento) {
            $mantenimiento->horarios()->delete();
            $mantenimiento->delete();
        });

        return $this->responderPanel($request, 'Mantenimiento eliminado correctamente.', 'panel.vehiculos.mantenimientos');
    }

    /**
     * Reglas compartidas por el registro y la edición.
     *
     * @return array<string, mixed>
     */
    private function datosValidados(Request $request, ?Mantenimiento $mantenimiento = null): array
    {
        $nombreUnico = 'unique:mantenimientos,nombre'.($mantenimiento ? ','.$mantenimiento->id : '');

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', $nombreUnico],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
        ], [
            'fecha_fin.after_or_equal' => 'La fecha de inicio no puede ser mayor a la fecha de fin.',
        ]);

        # la fecha de inicio no pueder ser menor que hoy

        $cambiaInicio = ! $mantenimiento || $datos['fecha_inicio'] !== $mantenimiento->fecha_inicio->toDateString();

        if ($cambiaInicio && Carbon::parse($datos['fecha_inicio'])->lt(today())) {
            throw ValidationException::withMessages([
                'fecha_inicio' => 'La fecha de inicio no puede ser anterior a hoy.',
            ]);
        }

        if ($mantenimiento
            && $datos['fecha_inicio'] !== $mantenimiento->fecha_inicio->toDateString()
            && $mantenimiento->diasConTrabajo() > 0) {
            throw ValidationException::withMessages([
                'fecha_inicio' => 'No se puede cambiar la fecha de inicio: el mantenimiento ya tiene días con imagen o realizados.',
            ]);
        }

        # no cruzarse con otro mantenimientos

        $consulta = Mantenimiento::where('fecha_inicio', '<=', $datos['fecha_fin'])
            ->where('fecha_fin', '>=', $datos['fecha_inicio']);

        if ($mantenimiento) {
            $consulta->where('id', '!=', $mantenimiento->id);
        }

        $cruce = $consulta->first();

        if ($cruce) {
            throw ValidationException::withMessages([
                'fecha_inicio' => "Las fechas se cruzan con el mantenimiento \"{$cruce->nombre}\" ({$cruce->fecha_inicio->format('d/m/Y')} - {$cruce->fecha_fin->format('d/m/Y')}).",
            ]);
        }

        if ($mantenimiento) {
            $conNuevasFechas = new Mantenimiento($datos);

            foreach ($mantenimiento->horarios()->with('responsable')->get() as $horario) {
                $fechas = $conNuevasFechas->fechasDelDia($horario->dia_semana);

                if ($horario->dias()->conTrabajo()->whereNotIn('fecha', $fechas)->exists()) {
                    throw ValidationException::withMessages([
                        'fecha_inicio' => 'Con esas fechas quedarían fuera días que ya tienen imagen o están realizados.',
                    ]);
                }

                $motivo = $horario->responsable->motivoNoDisponibleEn($fechas);

                if ($motivo) {
                    $dia = HorarioMantenimiento::DIAS[$horario->dia_semana];

                    throw ValidationException::withMessages([
                        'fecha_inicio' => "Horario del {$dia}: {$motivo}",
                    ]);
                }
            }
        }

        return $datos;
    }
}
