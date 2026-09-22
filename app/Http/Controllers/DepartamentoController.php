<?php

namespace App\Http\Controllers;

use App\Models\Departamento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartamentoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $departamentos = Departamento::withCount('provincias')
            ->when($request->string('buscar')->trim()->value(), function ($consulta, string $termino) {
                $consulta->where(function ($filtro) use ($termino) {
                    $filtro->where('nombre', 'like', "%{$termino}%")
                        ->orWhere('codigo', 'like', "%{$termino}%");
                });
            })
            ->orderBy('nombre')
            ->get();

        return view('panel.zonas.departamentos.Index', ['departamentos' => $departamentos]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:150|unique:departamentos,nombre',
            'codigo' => 'required|string|max:10|unique:departamentos,codigo',
        ]);

        Departamento::create($datos);

        return redirect()->route('panel.zonas.departamentos.index')->with('exito', 'Departamento registrado correctamente.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Departamento $departamento): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:150', Rule::unique('departamentos', 'nombre')->ignore($departamento->id)],
            'codigo' => ['required', 'string', 'max:10', Rule::unique('departamentos', 'codigo')->ignore($departamento->id)],
        ]);

        $departamento->update($datos);

        return redirect()->route('panel.zonas.departamentos.index')->with('exito', 'Departamento actualizado correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Departamento $departamento): RedirectResponse
    {
        if ($departamento->provincias()->exists()) {
            return back()->with('error', 'No se puede eliminar un departamento que tiene provincias registradas.');
        }

        $departamento->delete();

        return redirect()->route('panel.zonas.departamentos.index')->with('exito', 'Departamento eliminado correctamente.');
    }
}
