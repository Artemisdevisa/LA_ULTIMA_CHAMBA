<?php

namespace App\Http\Controllers;

use App\Models\ColorVehiculo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ColorVehiculoController extends Controller
{
    /**
     * La vista carga los colores por AJAX y DataTables los pagina en el navegador.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'data' => ColorVehiculo::latest()->orderByDesc('id')->get()->map(fn (ColorVehiculo $color): array => [
                    'id' => $color->id,
                    'nombre' => $color->nombre,
                    'color_rgb' => $color->color_rgb,
                    'descripcion' => $color->descripcion,
                    'creacion' => [
                        'mostrar' => $color->created_at?->format('d/m/Y H:i') ?? '',
                        'ordenar' => $color->created_at?->getTimestamp() ?? 0,
                    ],
                    'actualizacion' => [
                        'mostrar' => $color->updated_at?->format('d/m/Y H:i') ?? '',
                        'ordenar' => $color->updated_at?->getTimestamp() ?? 0,
                    ],
                    'actualizar_url' => route('panel.vehiculos.colores.update', $color),
                    'eliminar_url' => route('panel.vehiculos.colores.destroy', $color),
                ]),
            ]);
        }

        return view('panel.vehiculos.colores.Index');
    }

    /**
     * Registra un color nuevo.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        ColorVehiculo::create($this->datosValidados($request));

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Color registrado correctamente.'], 201);
        }

        return redirect()
            ->route('panel.vehiculos.colores')
            ->with('exito', 'Color registrado correctamente.');
    }

    /**
     * Actualiza el color indicado.
     */
    public function update(Request $request, ColorVehiculo $color): RedirectResponse|JsonResponse
    {
        $color->update($this->datosValidados($request, $color));

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Color actualizado correctamente.']);
        }

        return redirect()
            ->route('panel.vehiculos.colores')
            ->with('exito', 'Color actualizado correctamente.');
    }

    /**
     * Elimina el color indicado, solo si ningún vehículo lo usa.
     */
    public function destroy(Request $request, ColorVehiculo $color): RedirectResponse|JsonResponse
    {
        if ($color->vehiculos()->exists()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'No se puede eliminar: hay vehículos con este color.'], 422);
            }

            return redirect()
                ->route('panel.vehiculos.colores')
                ->with('error', 'No se puede eliminar: hay vehículos con este color.');
        }

        $color->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Color eliminado correctamente.']);
        }

        return redirect()
            ->route('panel.vehiculos.colores')
            ->with('exito', 'Color eliminado correctamente.');
    }

    /**
     * Reglas compartidas por el registro y la edición.
     *
     * @return array<string, mixed>
     */
    private function datosValidados(Request $request, ?ColorVehiculo $color = null): array
    {
        $nombreUnico = 'unique:color_vehicle,nombre'.($color ? ','.$color->id : '');

        return $request->validate([
            'nombre' => ['required', 'string', 'max:255', $nombreUnico],
            'color_rgb' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'descripcion' => ['required', 'string', 'max:255'],
        ]);
    }
}
