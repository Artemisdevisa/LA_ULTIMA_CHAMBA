<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\TipoVehiculo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TipoVehiculoController extends Controller
{
    use RespondeTabla;

    /**
     * Listado para DataTables con búsqueda y paginación en el navegador.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['data' => TipoVehiculo::latest()->orderByDesc('id')->get()->map(fn (TipoVehiculo $tipo): array => [
                ...$tipo->only(['id', 'nombre', 'descripcion', 'estado']),
                ...$this->fechasTabla($tipo),
                'actualizar_url' => route('panel.vehiculos.tipos_vehiculos.update', $tipo),
                'eliminar_url' => route('panel.vehiculos.tipos_vehiculos.destroy', $tipo),
                'estado_url' => route('panel.vehiculos.tipos_vehiculos.estado', $tipo),
            ])]);
        }

        return view('panel.vehiculos.tipos_vehiculos.Index');
    }

    /**
     * Registra un tipo de vehículo.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        TipoVehiculo::create($this->datosValidados($request));

        return $this->responderPanel($request, 'Tipo de vehículo registrado correctamente.', 'panel.vehiculos.tipos_vehiculos', 201);
    }

    /**
     * Actualiza el tipo de vehículo indicado.
     */
    public function update(Request $request, TipoVehiculo $tipo): RedirectResponse|JsonResponse
    {
        $tipo->update($this->datosValidados($request, $tipo));

        return $this->responderPanel($request, 'Tipo de vehículo actualizado correctamente.', 'panel.vehiculos.tipos_vehiculos');
    }

    /**
     * Elimina el tipo de vehículo si ningún vehículo lo usa.
     */
    public function destroy(Request $request, TipoVehiculo $tipo): RedirectResponse|JsonResponse
    {
        if ($tipo->vehiculos()->exists()) {
            return $this->responderPanel($request, 'No se puede eliminar: hay vehículos con este tipo de vehículo.', 'panel.vehiculos.tipos_vehiculos', 422);
        }

        $tipo->delete();

        return $this->responderPanel($request, 'Tipo de vehículo eliminado correctamente.', 'panel.vehiculos.tipos_vehiculos');
    }

    public function cambiarEstado(Request $request, TipoVehiculo $tipo): RedirectResponse|JsonResponse
    {
        $tipo->update(['estado' => ! $tipo->estado]);

        return $this->responderPanel($request, 'Estado actualizado correctamente.');
    }

    /**
     * Reglas compartidas por el registro y la edición.
     *
     * @return array<string, mixed>
     */
    private function datosValidados(Request $request, ?TipoVehiculo $tipo = null): array
    {
        $nombreUnico = 'unique:tipo_vehiculo,nombre'.($tipo ? ','.$tipo->id : '');

        return $request->validate([
            'nombre' => ['required', 'string', 'max:50', $nombreUnico],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
