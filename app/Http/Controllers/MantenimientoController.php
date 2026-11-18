<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\Mantenimiento;
use App\Models\MantenimientoDia;
use App\Models\MantenimientoHorario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MantenimientoController extends Controller
{
    use RespondeTabla;

    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            $filas = Mantenimiento::withCount('horarios')
                ->orderBy('fecha_inicio')
                ->get()
                ->map(fn (Mantenimiento $mantenimiento): array => $this->fila($mantenimiento))
                ->values();

            return response()->json(['data' => $filas]);
        }

        return view('panel.vehiculos.mantenimiento.Index');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $request->validate($this->reglas());
        $this->validarSolape($datos['fecha_inicio'], $datos['fecha_fin']);

        Mantenimiento::create($datos);

        return $this->responderPanel($request, 'Mantenimiento registrado correctamente.', 'panel.vehiculos.mantenimientos.index', 201);
    }

    public function update(Request $request, Mantenimiento $mantenimiento): RedirectResponse|JsonResponse
    {
        $datos = $request->validate($this->reglas());
        $this->validarSolape($datos['fecha_inicio'], $datos['fecha_fin'], $mantenimiento);

        $realizadosFuera = $mantenimiento->dias()
            ->where('mantenimiento_dias.estado', MantenimientoDia::REALIZADO)
            ->where(fn ($consulta) => $consulta
                ->whereDate('mantenimiento_dias.fecha', '<', $datos['fecha_inicio'])
                ->orWhereDate('mantenimiento_dias.fecha', '>', $datos['fecha_fin']))
            ->exists();

        if ($realizadosFuera) {
            throw ValidationException::withMessages([
                'fecha_inicio' => 'No se pueden cambiar las fechas: hay días ya realizados que quedarían fuera del nuevo periodo.',
            ]);
        }

        $nuevo = $mantenimiento->replicate()->fill($datos);

        if ($nuevo->fecha_inicio->toDateString() !== $mantenimiento->fecha_inicio->toDateString() || $nuevo->fecha_fin->toDateString() !== $mantenimiento->fecha_fin->toDateString()) {
            foreach ($mantenimiento->horarios as $horario) {
                if ($error = MantenimientoHorario::errorDeResponsable($horario->responsable_id, $horario->dia_semana, $nuevo)) {
                    throw ValidationException::withMessages(['fecha_fin' => "No se pueden cambiar las fechas: {$error}"]);
                }
            }
        }

        DB::transaction(function () use ($mantenimiento, $datos) {
            $mantenimiento->update($datos);

            foreach ($mantenimiento->horarios as $horario) {
                $horario->setRelation('mantenimiento', $mantenimiento);
                $horario->sincronizarDias();
            }
        });

        return $this->responderPanel($request, 'Mantenimiento actualizado correctamente.', 'panel.vehiculos.mantenimientos.index');
    }

    public function destroy(Request $request, Mantenimiento $mantenimiento): RedirectResponse|JsonResponse
    {
        if ($mantenimiento->dias()->where('mantenimiento_dias.estado', MantenimientoDia::REALIZADO)->exists()) {
            return $this->responderPanel($request, 'No se puede eliminar: tiene días de mantenimiento ya realizados.', null, 422);
        }

        DB::transaction(function () use ($mantenimiento) {
            Storage::disk('public')->delete($mantenimiento->dias()->whereNotNull('imagen')->pluck('imagen')->all());
            $mantenimiento->delete();
        });

        return $this->responderPanel($request, 'Mantenimiento eliminado correctamente.', 'panel.vehiculos.mantenimientos.index');
    }

    private function reglas(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
        ];
    }

    private function validarSolape(string $inicio, string $fin, ?Mantenimiento $actual = null): void
    {
        $choque = Mantenimiento::queSeSolapan($inicio, $fin)
            ->when($actual, fn ($consulta) => $consulta->where('id', '!=', $actual->id))
            ->first();

        if ($choque) {
            throw ValidationException::withMessages([
                'fecha_inicio' => "Las fechas se cruzan con «{$choque->nombre}» (del {$choque->fecha_inicio->format('d/m/Y')} al {$choque->fecha_fin->format('d/m/Y')}).",
            ]);
        }
    }

    private function fila(Mantenimiento $mantenimiento): array
    {
        return [
            'id' => $mantenimiento->id,
            'nombre' => $mantenimiento->nombre,
            'fecha_inicio' => $mantenimiento->fecha_inicio->toDateString(),
            'fecha_fin' => $mantenimiento->fecha_fin->toDateString(),
            'inicio_texto' => $mantenimiento->fecha_inicio->format('d/m/Y'),
            'fin_texto' => $mantenimiento->fecha_fin->format('d/m/Y'),
            'horarios_count' => $mantenimiento->horarios_count,
            'horarios_url' => route('panel.vehiculos.mantenimientos.horarios.index', $mantenimiento),
            'actualizar_url' => route('panel.vehiculos.mantenimientos.update', $mantenimiento),
            'eliminar_url' => route('panel.vehiculos.mantenimientos.destroy', $mantenimiento),
        ];
    }
}
