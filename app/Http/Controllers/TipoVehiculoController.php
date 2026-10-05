<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TipoVehiculo;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class TipoVehiculoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        // Filtros de la URL, ej: ?buscar=rojo&filas=10
        $buscar = trim((string) $request->input('buscar'));
        $filas = $request->integer('filas');
        $filas = $filas > 0 ? min($filas, 100) : 10;

        // select * from color_vehicle
        $consulta = TipoVehiculo::query();

        // ... where nombre like '%rojo%'
        if ($buscar !== '') {
            $consulta->where('nombre', 'like', "%{$buscar}%");
        }

        // ... order by created_at desc limit 10  (aquí se ejecuta)
        $tipos = $consulta->latest()->paginate($filas)->withQueryString();

        return view('panel.vehiculos.tipos_vehiculos.Index', [
            'tipos' => $tipos,
        ]);
    }

    /**
     * Registra un color nuevo.
     */
    public function store(Request $request): RedirectResponse
    {
        TipoVehiculo::create($this->datosValidados($request));

        return redirect()
            ->route('panel.vehiculos.tipos_vehiculos')
            ->with('exito', 'Tipo Vehiculo registrado correctamente.');
    }

    /**
     * Actualiza el color indicado.
     */
    public function update(Request $request, TipoVehiculo $tipo): RedirectResponse
    {
        $tipo->update($this->datosValidados($request, $tipo));

        return redirect()
            ->route('panel.vehiculos.tipos_vehiculos')
            ->with('exito', 'Tipo Vehiculo actualizado correctamente.');
    }

    /**
     * Elimina el color indicado, solo si ningún vehículo lo usa.
     */
    public function destroy(TipoVehiculo $tipo): RedirectResponse
    {
        if ($tipo->vehiculos()->exists()) {
            return redirect()
                ->route('panel.vehiculos.tipos_vehiculos')
                ->with('error', 'No se puede eliminar: hay vehículos con este tipo vehiculo.');
        }

        $tipo->delete();

        return redirect()
            ->route('panel.vehiculos.tipos_vehiculos')
            ->with('exito', 'Tipo vehiculo eliminado correctamente.');
    }

    public function cambiarEstado(TipoVehiculo $tipo): RedirectResponse
    {
        $tipo->update(['estado' => ! $tipo->estado]);

        return back()->with('exito', 'Estado actualizado correctamente.');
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
