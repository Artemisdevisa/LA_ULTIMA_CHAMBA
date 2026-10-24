<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\Marca;
use App\Models\Modelo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModeloController extends Controller
{
    use RespondeTabla;

    /**
     * Listado para DataTables con búsqueda y paginación en el navegador.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['data' => Modelo::with('marca')->latest()->orderByDesc('id')->get()->map(fn (Modelo $modelo): array => [
                ...$modelo->only(['id', 'nombre', 'descripcion', 'marca_id']),
                ...$this->fechasTabla($modelo),
                'marca' => $modelo->marca?->nombre ?? '',
                'actualizar_url' => route('panel.vehiculos.modelos.update', $modelo),
                'eliminar_url' => route('panel.vehiculos.modelos.destroy', $modelo),
            ])]);
        }

        return view('panel.vehiculos.modelos.Index', ['marcas' => Marca::orderBy('nombre')->get()]);
    }

    /**
     * Registra un modelo nuevo.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        Modelo::create($this->datosValidados($request));

        return $this->responderPanel($request, 'Modelo registrado correctamente.', 'panel.vehiculos.modelos', 201);
    }

    /**
     * Actualiza el modelo indicado.
     */
    public function update(Request $request, Modelo $modelo): RedirectResponse|JsonResponse
    {
        $modelo->update($this->datosValidados($request, $modelo));

        return $this->responderPanel($request, 'Modelo actualizado correctamente.', 'panel.vehiculos.modelos');
    }

    /**
     * Elimina el modelo, solo si ningún vehículo lo usa.
     */
    public function destroy(Request $request, Modelo $modelo): RedirectResponse|JsonResponse
    {
        if ($modelo->vehiculos()->exists()) {
            return $this->responderPanel($request, 'No se puede eliminar: hay vehículos con este modelo.', 'panel.vehiculos.modelos', 422);
        }

        $modelo->delete();

        return $this->responderPanel($request, 'Modelo eliminado correctamente.', 'panel.vehiculos.modelos');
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
