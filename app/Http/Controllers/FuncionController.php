<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\Funcion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FuncionController extends Controller
{
    use RespondeTabla;

    /**
     * Listado para DataTables: la página carga vacía y la tabla pide los datos en JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['data' => Funcion::withCount('personal')->orderBy('nombre')->get()->map(fn (Funcion $funcion): array => [
                ...$funcion->only(['id', 'nombre', 'descripcion', 'es_predefinida', 'requiere_cuenta', 'acceso_panel', 'personal_count']),
                'estado' => $funcion->activo,
                'tipo' => $funcion->es_predefinida ? 'Predefinida' : 'Personalizada',
                'creada' => $funcion->created_at->translatedFormat('l d \d\e F, Y'),
                'actualizada' => $funcion->updated_at->translatedFormat('l d \d\e F, Y'),
                ...$this->fechasTabla($funcion),
                'actualizar_url' => route('panel.personal.funciones.update', $funcion),
                'eliminar_url' => route('panel.personal.funciones.destroy', $funcion),
                'estado_url' => route('panel.personal.funciones.estado', $funcion),
            ])]);
        }

        return view('panel.personal.funciones.Index');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:100|unique:funciones,nombre',
            'descripcion' => 'nullable|string|max:255',
            'requiere_cuenta' => 'nullable|boolean',
            'acceso_panel' => 'nullable|boolean',
        ]);
        $datos['requiere_cuenta'] = $request->boolean('requiere_cuenta');
        $datos['acceso_panel'] = $request->boolean('acceso_panel');

        Funcion::create($datos);

        return $this->responderPanel($request, 'Función registrada correctamente.', 'panel.personal.funciones.index', 201);
    }

    public function update(Request $request, Funcion $funcion): RedirectResponse|JsonResponse
    {
        if ($funcion->es_predefinida && $request->input('nombre') !== $funcion->nombre) {
            throw ValidationException::withMessages(['nombre' => 'No se puede cambiar el nombre de una función predefinida.']);
        }

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', Rule::unique('funciones', 'nombre')->ignore($funcion->id)],
            'descripcion' => 'nullable|string|max:255',
            'requiere_cuenta' => 'nullable|boolean',
            'acceso_panel' => 'nullable|boolean',
        ]);
        $datos['requiere_cuenta'] = $request->boolean('requiere_cuenta');
        $datos['acceso_panel'] = $request->boolean('acceso_panel');

        $funcion->update($datos);

        return $this->responderPanel($request, 'Función actualizada correctamente.', 'panel.personal.funciones.index');
    }

    public function destroy(Request $request, Funcion $funcion): RedirectResponse|JsonResponse
    {
        if ($funcion->es_predefinida) {
            return $this->responderPanel($request, 'No se puede eliminar una función predefinida.', null, 422);
        }

        if ($funcion->personal()->withTrashed()->exists()) {
            return $this->responderPanel($request, 'No se puede eliminar una función que tiene personal asignado.', null, 422);
        }

        $funcion->delete();

        return $this->responderPanel($request, 'Función eliminada correctamente.', 'panel.personal.funciones.index');
    }

    public function cambiarEstado(Request $request, Funcion $funcion): RedirectResponse|JsonResponse
    {
        if ($funcion->es_predefinida && $funcion->activo) {
            return $this->responderPanel($request, 'No se puede desactivar una función predefinida.', null, 422);
        }

        $funcion->update(['activo' => ! $funcion->activo]);

        return $this->responderPanel($request, $funcion->activo ? 'Función activada correctamente.' : 'Función desactivada correctamente.');
    }
}
