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
        // Filtros de la URL, ej: ?buscar=volvo&filas=10
        $buscar = trim((string) $request->input('buscar'));
        $filas = $request->integer('filas');
        $filas = $filas > 0 ? min($filas, 100) : 10;

        // select * from marcas
        $consulta = Marca::query();

        // ... where nombre like '%volvo%'
        if ($buscar !== '') {
            $consulta->where('nombre', 'like', "%{$buscar}%");
        }

        // ... order by created_at desc limit 10  (aquí se ejecuta)
        $marcas = $consulta->latest()->paginate($filas)->withQueryString();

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
     * Invierte el estado de la marca: Activo pasa a Inactivo y viceversa.
     */
    public function cambiarEstado(Marca $marca): RedirectResponse
    {
        $marca->update(['estado' => ! $marca->estado]);

        return back()->with('exito', 'Estado actualizado correctamente.');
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
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}
