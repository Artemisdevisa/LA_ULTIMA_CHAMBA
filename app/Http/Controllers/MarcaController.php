<?php

namespace App\Http\Controllers;

use App\Models\Marca;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarcaController extends Controller
{
    /**
     * Listado paginado con búsqueda por nombre.
     */
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->input('buscar'));

        $marcas = Marca::withCount('modelos')
            ->when($buscar !== '', fn ($consulta) => $consulta->where('nombre', 'like', "%{$buscar}%"))
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        return view('panel.vehiculos.marcas.Index', [
            'marcas' => $marcas,
        ]);
    }

    /**
     * Registra una marca nueva.
     */
    public function store(Request $request): RedirectResponse
    {
        Marca::create($this->datosValidados($request));

        return redirect()
            ->route('panel.vehiculos.marcas')
            ->with('exito', 'Marca registrada correctamente.');
    }

    /**
     * Actualiza la marca indicada.
     */
    public function update(Request $request, Marca $marca): RedirectResponse
    {
        $marca->update($this->datosValidados($request, $marca));

        return redirect()
            ->route('panel.vehiculos.marcas')
            ->with('exito', 'Marca actualizada correctamente.');
    }

    /**
     * Elimina la marca indicada, solo si no tiene modelos.
     */
    public function destroy(Marca $marca): RedirectResponse
    {
        if ($marca->modelos()->exists()) {
            return redirect()
                ->route('panel.vehiculos.marcas')
                ->with('error', 'No se puede eliminar: la marca tiene modelos registrados.');
        }

        $marca->delete();

        return redirect()
            ->route('panel.vehiculos.marcas')
            ->with('exito', 'Marca eliminada correctamente.');
    }

    /**
     * Reglas compartidas por el registro y la edición.
     *
     * @return array<string, mixed>
     */
    private function datosValidados(Request $request, ?Marca $marca = null): array
    {
        $nombreUnico = 'unique:marcas,nombre'.($marca ? ','.$marca->id : '');

        return $request->validate([
            'nombre' => ['required', 'string', 'max:255', $nombreUnico],
            'descripcion' => ['required', 'string', 'max:255'],
            'estado' => ['required', 'boolean'],
        ]);
    }
}
