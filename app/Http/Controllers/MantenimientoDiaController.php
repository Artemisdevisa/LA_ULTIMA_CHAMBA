<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\MantenimientoDia;
use App\Models\MantenimientoHorario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MantenimientoDiaController extends Controller
{
    use RespondeTabla;

    public function index(Request $request, MantenimientoHorario $horario): View|JsonResponse
    {
        if ($request->expectsJson()) {
            $filas = $horario->dias()
                ->orderBy('fecha')
                ->get()
                ->map(fn (MantenimientoDia $dia): array => $this->fila($dia))
                ->values();

            return response()->json(['data' => $filas]);
        }

        return view('panel.vehiculos.mantenimiento.Dias', [
            'horario' => $horario->load(['mantenimiento', 'vehiculo', 'responsable']),
        ]);
    }

    public function update(Request $request, MantenimientoDia $dia): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'observacion' => ['nullable', 'string', 'max:500'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'imagen.image' => 'El archivo debe ser una imagen.',
            'imagen.mimes' => 'La imagen debe ser JPG, PNG o WEBP.',
            'imagen.max' => 'La imagen no puede pesar más de 2 MB.',
        ]);

        $cambios = [
            'observacion' => $datos['observacion'] ?? null,
            'estado' => $request->boolean('realizado') ? MantenimientoDia::REALIZADO : MantenimientoDia::NO_REALIZADO,
        ];

        if ($request->hasFile('imagen')) {
            if ($dia->imagen) {
                Storage::disk('public')->delete($dia->imagen);
            }

            $cambios['imagen'] = $request->file('imagen')->store('mantenimientos', 'public');
        }

        $dia->update($cambios);

        return $this->responderPanel($request, 'Día de mantenimiento actualizado correctamente.', null);
    }

    private function fila(MantenimientoDia $dia): array
    {
        return [
            'id' => $dia->id,
            'fecha' => $dia->fecha->toDateString(),
            'fecha_texto' => $dia->fecha->format('d/m/Y'),
            'observacion' => $dia->observacion,
            'imagen_url' => $dia->urlImagen(),
            'estado' => $dia->estado,
            'estado_texto' => MantenimientoDia::ESTADOS[$dia->estado],
            'realizado' => $dia->estado === MantenimientoDia::REALIZADO,
            'actualizar_url' => route('panel.vehiculos.mantenimientos.dias.update', $dia),
        ];
    }
}
