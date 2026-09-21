<?php

namespace App\Http\Controllers;

use App\Models\Funcion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FuncionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $funciones = Funcion::withCount('personal')->orderBy('nombre')->get();

        return view('panel.personal.funciones.Index', ['funciones' => $funciones]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('panel.personal.funciones.Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:100|unique:funciones,nombre',
            'descripcion' => 'nullable|string|max:255',
        ]);

        Funcion::create($datos);

        return redirect()->route('panel.personal.funciones.index')->with('exito', 'Función registrada correctamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Funcion $funcion): View
    {
        $funcion->loadCount('personal');

        return view('panel.personal.funciones.Show', ['funcion' => $funcion]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Funcion $funcion): View
    {
        return view('panel.personal.funciones.Edit', ['funcion' => $funcion]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Funcion $funcion): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', Rule::unique('funciones', 'nombre')->ignore($funcion->id)],
            'descripcion' => 'nullable|string|max:255',
        ]);

        $funcion->update($datos);

        return redirect()->route('panel.personal.funciones.index')->with('exito', 'Función actualizada correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Funcion $funcion): RedirectResponse
    {
        if ($funcion->es_predefinida) {
            return back()->with('error', 'No se puede eliminar una función predefinida.');
        }

        if ($funcion->personal()->exists()) {
            return back()->with('error', 'No se puede eliminar una función que tiene personal asignado.');
        }

        $funcion->delete();

        return redirect()->route('panel.personal.funciones.index')->with('exito', 'Función eliminada correctamente.');
    }
}
