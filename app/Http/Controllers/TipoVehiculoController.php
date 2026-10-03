<?php

namespace App\Http\Controllers;

use App\Models\TipoVehiculo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TipoVehiculoController extends Controller
{
    /**
     * Listado paginado con búsqueda por nombre.
     */
    public function index(Request $request): View
    {
        // Filtros de la URL, ej: ?buscar=compactador&filas=10
        $buscar = trim((string) $request->input('buscar'));
        $filas = $request->integer('filas');
        $filas = $filas > 0 ? min($filas, 100) : 10;

        // select * from tipo_vehiculo
        $consulta = TipoVehiculo::query();

        // ... where nombre like '%compactador%'
        if ($buscar !== '') {
            $consulta->where('nombre', 'like', "%{$buscar}%");
        }

        // ... order by created_at desc limit 10  (aquí se ejecuta)
        $tipos = $consulta->latest()->paginate($filas)->withQueryString();

        return view('panel.vehiculos.tipos.Index', [
            'tipos' => $tipos,
        ]);
    }

    /**
     * Registra un tipo nuevo.
     */
    public function store(Request $request): RedirectResponse
    {
        TipoVehiculo::create($this->datosValidados($request));

        return redirect()
            ->route('panel.vehiculos.tipos')
            ->with('exito', 'Tipo registrado correctamente.');
    }

    /**
     * Actualiza el tipo indicado.
     */
    public function update(Request $request, TipoVehiculo $tipo): RedirectResponse
    {
        $tipo->update($this->datosValidados($request, $tipo));

        return redirect()
            ->route('panel.vehiculos.tipos')
            ->with('exito', 'Tipo actualizado correctamente.');
    }

    /**
     * Invierte el estado del tipo: Activo pasa a Inactivo y viceversa.
     */
    public function cambiarEstado(TipoVehiculo $tipo): RedirectResponse
    {
        $tipo->update(['estado' => ! $tipo->estado]);

        return back()->with('exito', 'Estado actualizado correctamente.');
    }

    /**
     * Elimina el tipo indicado, solo si ningún vehículo lo usa.
     */
    public function destroy(TipoVehiculo $tipo): RedirectResponse
    {
        if ($tipo->vehiculos()->exists()) {
            return redirect()
                ->route('panel.vehiculos.tipos')
                ->with('error', 'No se puede eliminar: hay vehículos de este tipo.');
        }

        $tipo->delete();

        return redirect()
            ->route('panel.vehiculos.tipos')
            ->with('exito', 'Tipo eliminado correctamente.');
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
            'nombre' => ['required', 'string', 'max:255', $nombreUnico],
            'descripcion' => ['required', 'string', 'max:255'],
        ]);
    }
}
