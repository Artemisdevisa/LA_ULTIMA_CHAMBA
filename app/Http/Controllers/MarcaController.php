<?php

namespace App\Http\Controllers;

use App\Models\Marca;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
     * Registra una marca nueva con su imagen opcional.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $this->datosValidados($request);

        if ($request->hasFile('imagen')) {
            $datos['imagen'] = $request->file('imagen')->store('marcas', 'public');
        }

        Marca::create($datos);

        return redirect()
            ->route('panel.vehiculos.marcas')
            ->with('exito', 'Marca registrada correctamente.');
    }

    /**
     * Actualiza la marca; si llega una imagen nueva reemplaza la anterior.
     */
    public function update(Request $request, Marca $marca): RedirectResponse
    {
        $datos = $this->datosValidados($request, $marca);

        if ($request->hasFile('imagen')) {
            $this->eliminarImagen($marca);
            $datos['imagen'] = $request->file('imagen')->store('marcas', 'public');
        } else {
            unset($datos['imagen']);
        }

        $marca->update($datos);

        return redirect()
            ->route('panel.vehiculos.marcas')
            ->with('exito', 'Marca actualizada correctamente.');
    }

    /**
     * Elimina la marca y su imagen, solo si no tiene modelos.
     */
    public function destroy(Marca $marca): RedirectResponse
    {
        if ($marca->modelos()->exists()) {
            return redirect()
                ->route('panel.vehiculos.marcas')
                ->with('error', 'No se puede eliminar: la marca tiene modelos registrados.');
        }

        $this->eliminarImagen($marca);
        $marca->delete();

        return redirect()
            ->route('panel.vehiculos.marcas')
            ->with('exito', 'Marca eliminada correctamente.');
    }

    private function eliminarImagen(Marca $marca): void
    {
        if ($marca->imagen) {
            Storage::disk('public')->delete($marca->imagen);
        }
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
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}
