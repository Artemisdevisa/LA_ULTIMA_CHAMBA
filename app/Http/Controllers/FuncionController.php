<?php

namespace App\Http\Controllers;

use App\Models\Funcion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FuncionController extends Controller
{
    public function index(): View
    {
        $funciones = Funcion::withCount('personal')->orderBy('nombre')->get();

        return view('panel.personal.funciones.Index', ['funciones' => $funciones]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:100|unique:funciones,nombre',
            'descripcion' => 'nullable|string|max:255',
            'requiere_cuenta' => 'nullable|boolean',
        ]);
        $datos['requiere_cuenta'] = $request->boolean('requiere_cuenta');

        Funcion::create($datos);

        return redirect()->route('panel.personal.funciones.index')->with('exito', 'Función registrada correctamente.');
    }

    public function update(Request $request, Funcion $funcion): RedirectResponse
    {
        if ($funcion->es_predefinida && $request->input('nombre') !== $funcion->nombre) {
            return back()->withErrors(['nombre' => 'No se puede cambiar el nombre de una función predefinida.'])->withInput();
        }

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', Rule::unique('funciones', 'nombre')->ignore($funcion->id)],
            'descripcion' => 'nullable|string|max:255',
            'requiere_cuenta' => 'nullable|boolean',
        ]);
        $datos['requiere_cuenta'] = $request->boolean('requiere_cuenta');

        $funcion->update($datos);

        return redirect()->route('panel.personal.funciones.index')->with('exito', 'Función actualizada correctamente.');
    }

    public function destroy(Funcion $funcion): RedirectResponse
    {
        if ($funcion->es_predefinida) {
            return back()->with('error', 'No se puede eliminar una función predefinida.');
        }

        if ($funcion->personal()->withTrashed()->exists()) {
            return back()->with('error', 'No se puede eliminar una función que tiene personal asignado.');
        }

        $funcion->delete();

        return redirect()->route('panel.personal.funciones.index')->with('exito', 'Función eliminada correctamente.');
    }

    public function cambiarEstado(Request $request, Funcion $funcion): RedirectResponse|JsonResponse
    {
        if ($funcion->es_predefinida && $funcion->activo) {
            $mensaje = 'No se puede desactivar una función predefinida.';

            return $request->wantsJson()
                ? response()->json(['error' => $mensaje], 422)
                : back()->with('error', $mensaje);
        }

        $funcion->update(['activo' => ! $funcion->activo]);

        if ($request->wantsJson()) {
            return response()->json(['activo' => $funcion->activo]);
        }

        return back()->with('exito', $funcion->activo ? 'Función activada correctamente.' : 'Función desactivada correctamente.');
    }
}
