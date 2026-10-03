<?php

namespace App\Http\Controllers;

use App\Models\Marca;
use App\Models\Modelo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModeloController extends Controller
{
    /**
     * Listado paginado con búsqueda por nombre del modelo o de la marca.
     */
    public function index(Request $request): View
    {
        // Filtros de la URL, ej: ?buscar=fmx&filas=10
        $buscar = trim((string) $request->input('buscar'));
        $filas = $request->integer('filas');
        $filas = $filas > 0 ? min($filas, 100) : 10;

        // select * from modelos (con su marca)
        $consulta = Modelo::with('marca');

        // ... where (nombre like '%fmx%' or el nombre de la marca like '%fmx%')
        if ($buscar !== '') {
            $consulta->where(fn ($filtro) => $filtro
                ->where('nombre', 'like', "%{$buscar}%")
                ->orWhereRelation('marca', 'nombre', 'like', "%{$buscar}%"));
        }

        // ... order by created_at desc limit 10  (aquí se ejecuta)
        $modelos = $consulta->latest()->paginate($filas)->withQueryString();

        return view('panel.vehiculos.modelos.Index', [
            'modelos' => $modelos,
            'marcas' => Marca::orderBy('nombre')->get(),
        ]);
    }

    /**
     * Registra un modelo nuevo.
     */
    public function store(Request $request): RedirectResponse
    {
        Modelo::create($this->datosValidados($request));

        return redirect()
            ->route('panel.vehiculos.modelos')
            ->with('exito', 'Modelo registrado correctamente.');
    }

    /**
     * Actualiza el modelo indicado.
     */
    public function update(Request $request, Modelo $modelo): RedirectResponse
    {
        $modelo->update($this->datosValidados($request, $modelo));

        return redirect()
            ->route('panel.vehiculos.modelos')
            ->with('exito', 'Modelo actualizado correctamente.');
    }

    /**
     * Elimina el modelo, solo si ningún vehículo lo usa.
     */
    public function destroy(Modelo $modelo): RedirectResponse
    {
        if ($modelo->vehiculos()->exists()) {
            return redirect()
                ->route('panel.vehiculos.modelos')
                ->with('error', 'No se puede eliminar: hay vehículos con este modelo.');
        }

        $modelo->delete();

        return redirect()
            ->route('panel.vehiculos.modelos')
            ->with('exito', 'Modelo eliminado correctamente.');
    }

    /**
     * Reglas compartidas por el registro y la edición.
     *
     * @return array<string, mixed>
     */
    private function datosValidados(Request $request, ?Modelo $modelo = null): array
    {
        $nombreUnico = 'unique:modelos,nombre'.($modelo ? ','.$modelo->id : '');

        return $request->validate([
            'nombre' => ['required', 'string', 'max:255', $nombreUnico],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'marca_id' => ['required', 'exists:marcas,id'],
        ]);
    }
}
