<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\DiaMantenimiento;
use App\Models\HorarioMantenimiento;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DiaMantenimientoController extends Controller
{
    use RespondeTabla;

    /**
     * Lista los días del horario.
     */
    public function index(Request $request, HorarioMantenimiento $horario): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'data' => $horario->dias()->orderBy('fecha')->get()->map(fn (DiaMantenimiento $dia): array => [
                    'id' => $dia->id,
                    'fecha' => $dia->fecha->toDateString(),
                    'fecha_tabla' => [
                        'mostrar' => $dia->fecha->format('d/m/Y'),
                        'ordenar' => $dia->fecha->getTimestamp(),
                    ],
                    'observacion' => $dia->observacion ?? '',
                    'observacion_texto' => $dia->observacion ?: '-',
                    'imagen_url' => $dia->imagen ? asset('storage/'.$dia->imagen) : null,
                    'estado' => $dia->estado,
                    'realizado' => $dia->estado === 'realizado',
                    'actualizar_url' => route('panel.vehiculos.dias-mantenimiento.update', $dia),
                ]),
            ]);
        }

        $horario->load(['mantenimiento', 'vehiculo']);

        return view('panel.vehiculos.mantenimientos.Dias', ['horario' => $horario]);
    }

    /**
     * Actualiza la observación, la imagen y el estado del día.
     */
    public function update(Request $request, DiaMantenimiento $dia): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'observacion' => ['nullable', 'string', 'max:500'],
            'realizado' => ['nullable', 'boolean'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $datos['estado'] = $request->boolean('realizado') ? 'realizado' : 'no_realizado';
        unset($datos['realizado']);

        if ($request->hasFile('imagen')) {
            if ($dia->imagen) {
                Storage::disk('public')->delete($dia->imagen);
            }
            $datos['imagen'] = $request->file('imagen')->store('mantenimientos', 'public');
        } elseif ($request->boolean('quitar_imagen')) {
            if ($dia->imagen) {
                Storage::disk('public')->delete($dia->imagen);
            }
            $datos['imagen'] = null;
        } else {
            unset($datos['imagen']);
        }

        $dia->update($datos);

        return $this->responderPanel($request, 'Día de mantenimiento actualizado correctamente.');
    }
}
