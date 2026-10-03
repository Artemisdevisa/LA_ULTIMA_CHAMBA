<?php

namespace App\Http\Controllers;

use App\Models\ColorVehiculo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ColorVehiculoController extends Controller
{
    /**
     * Listado paginado con búsqueda por nombre.
     */
    public function index(Request $request): View
    {
        // Filtros de la URL, ej: ?buscar=rojo&filas=10
        $buscar = trim((string) $request->input('buscar'));
        $filas = $request->integer('filas');
        $filas = $filas > 0 ? min($filas, 100) : 10;

        // select * from color_vehicle
        $consulta = ColorVehiculo::query();

        // ... where nombre like '%rojo%'
        if ($buscar !== '') {
            $consulta->where('nombre', 'like', "%{$buscar}%");
        }

        // ... order by created_at desc limit 10  (aquí se ejecuta)
        $colores = $consulta->latest()->paginate($filas)->withQueryString();

        return view('panel.vehiculos.colores.Index', [
            'colores' => $colores,
        ]);
    }

    /**
     * Registra un color nuevo.
     */
    public function store(Request $request): RedirectResponse
    {
        ColorVehiculo::create($this->datosValidados($request));

        return redirect()
            ->route('panel.vehiculos.colores')
            ->with('exito', 'Color registrado correctamente.');
    }

    /**
     * Actualiza el color indicado.
     */
    public function update(Request $request, ColorVehiculo $color): RedirectResponse
    {
        $color->update($this->datosValidados($request, $color));

        return redirect()
            ->route('panel.vehiculos.colores')
            ->with('exito', 'Color actualizado correctamente.');
    }

    /**
     * Elimina el color indicado, solo si ningún vehículo lo usa.
     */
    public function destroy(ColorVehiculo $color): RedirectResponse
    {
        if ($color->vehiculos()->exists()) {
            return redirect()
                ->route('panel.vehiculos.colores')
                ->with('error', 'No se puede eliminar: hay vehículos con este color.');
        }

        $color->delete();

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
