<?php

namespace App\Http\Controllers;

use App\Models\Rol;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RolController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $roles = Rol::withCount('usuarios')->orderBy('nombre')->get();

        return view('panel.usuariosRoles.roles.Index', ['roles' => $roles]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:50|unique:roles,nombre',
            'descripcion' => 'nullable|string|max:255',
        ]);

        Rol::create($datos);

        return redirect()->route('panel.usuarios-roles.roles.index')->with('exito', 'Rol registrado correctamente.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Rol $rol): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:50', Rule::unique('roles', 'nombre')->ignore($rol->id)],
            'descripcion' => 'nullable|string|max:255',
        ]);

        $rol->update($datos);

        return redirect()->route('panel.usuarios-roles.roles.index')->with('exito', 'Rol actualizado correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Rol $rol): RedirectResponse
    {
        if ($rol->usuarios()->exists()) {
            return back()->with('error', 'No se puede eliminar un rol que tiene usuarios asignados.');
        }

        $rol->delete();

        return redirect()->route('panel.usuarios-roles.roles.index')->with('exito', 'Rol eliminado correctamente.');
    }

    public function cambiarEstado(Request $request, Rol $rol): RedirectResponse|JsonResponse
    {
        $rol->update(['activo' => ! $rol->activo]);

        if ($request->wantsJson()) {
            return response()->json(['activo' => $rol->activo]);
        }

        return back()->with('exito', $rol->activo ? 'Rol activado correctamente.' : 'Rol desactivado correctamente.');
    }
}
