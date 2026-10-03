<?php

namespace App\Http\Controllers;

use App\Models\ColorVehiculo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ColorVehiculoController extends Controller
{
    public function index(Request $request): View
    {
        // Filtros de la URL, ej: ?buscar=ABC&tipo=2&filas=10
        $buscar = trim((string) $request->input('buscar'));
        $tipo = $request->integer('tipo');
        $filas = $request->integer('filas');
        $filas = $filas > 0 ? min($filas, 10) : 10;

        // select * from vehicle
        $consulta = ColorVehiculo::query();

        // ... where (placa like '%ABC%' or el nombre del modelo like '%ABC%')
        if ($buscar !== '') {
            $consulta->where(fn ($filtro) => $filtro
                ->where('placa', 'like', "%{$buscar}%"));
        }

        // ... and tipo_vehiculo_id = 2
        if ($tipo) {
            $consulta->where('tipo_vehiculo_id', $tipo);
        }

        // ... order by created_at desc limit 10  (aquí se ejecuta)
        $colores = $consulta->latest()->paginate($filas)->withQueryString();

        // Datos para la tabla y para los <select> del modal
        return view('panel.vehiculos.colores.Index', [
            'colores' => $colores,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        ColorVehiculo::create($this->datosValidados($request));

        return redirect()
            ->route('panel.vehiculos.colores')
            ->with('exito', 'Color registrado correctamente.');
    }

    public function update(Request $request, Color $color): RedirectResponse
    {
        $color->update($this->datosValidados($request, $color));

        return redirect()
            ->route('panel.vehiculos.colores')
            ->with('exito', 'Color actualizado correctamente.');
    }

    /**
     * Elimina el vehículo indicado.
     */
    public function destroy(Color $color): RedirectResponse
    {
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
