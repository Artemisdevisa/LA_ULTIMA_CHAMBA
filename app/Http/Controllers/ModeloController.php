<?php

namespace App\Http\Controllers;

use App\Models\Marca;
use App\Models\Modelo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ModeloController extends Controller
{
    /**
     * Listado paginado con búsqueda por nombre del modelo o de la marca.
     */
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->input('buscar'));

        $modelos = Modelo::with('marca')
            ->when($buscar !== '', fn ($consulta) => $consulta->where(fn ($filtro) => $filtro
                ->where('nombre', 'like', "%{$buscar}%")
                ->orWhereRelation('marca', 'nombre', 'like', "%{$buscar}%")))
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        return view('panel.vehiculos.modelos.Index', [
            'modelos' => $modelos,
            'marcas' => Marca::orderBy('nombre')->get(),
        ]);
    }

    /**
     * Registra un modelo nuevo con su imagen opcional.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $this->datosValidados($request);

        if ($request->hasFile('imagen')) {
            $datos['imagen'] = $request->file('imagen')->store('modelos', 'public');
        }

        Modelo::create($datos);

        return redirect()
            ->route('panel.vehiculos.modelos')
            ->with('exito', 'Modelo registrado correctamente.');
    }

    /**
     * Actualiza el modelo; si llega una imagen nueva reemplaza la anterior.
     */
    public function update(Request $request, Modelo $modelo): RedirectResponse
    {
        $datos = $this->datosValidados($request, $modelo);

        if ($request->hasFile('imagen')) {
            $this->eliminarImagen($modelo);
            $datos['imagen'] = $request->file('imagen')->store('modelos', 'public');
        } else {
            unset($datos['imagen']);
        }

        $modelo->update($datos);

        return redirect()
            ->route('panel.vehiculos.modelos')
            ->with('exito', 'Modelo actualizado correctamente.');
    }

    /**
     * Elimina el modelo y su imagen, solo si ningún vehículo lo usa.
     */
    public function destroy(Modelo $modelo): RedirectResponse
    {
        if ($modelo->vehiculos()->exists()) {
            return redirect()
                ->route('panel.vehiculos.modelos')
                ->with('error', 'No se puede eliminar: hay vehículos con este modelo.');
        }

        $this->eliminarImagen($modelo);
        $modelo->delete();

        return redirect()
            ->route('panel.vehiculos.modelos')
            ->with('exito', 'Modelo eliminado correctamente.');
    }

    private function eliminarImagen(Modelo $modelo): void
    {
        if ($modelo->imagen) {
            Storage::disk('public')->delete($modelo->imagen);
        }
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
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}
