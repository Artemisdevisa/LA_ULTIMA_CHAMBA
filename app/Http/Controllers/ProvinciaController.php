<?php

namespace App\Http\Controllers;

use App\Models\Departamento;
use App\Models\Provincia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProvinciaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $provincias = Provincia::with('departamento')->withCount('distritos')
            ->when($request->string('buscar')->trim()->value(), function ($consulta, string $termino) {
                $consulta->where(function ($filtro) use ($termino) {
                    $filtro->where('nombre', 'like', "%{$termino}%")
                        ->orWhere('codigo', 'like', "%{$termino}%");
                });
            })
            ->when($request->integer('departamento_id'), fn ($consulta, int $id) => $consulta->where('departamento_id', $id))
            ->orderBy('nombre')
            ->paginate(20)
            ->withQueryString();

        return view('panel.zonas.provincias.Index', [
            'provincias' => $provincias,
            'departamentos' => Departamento::orderBy('nombre')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'departamento_id' => 'required|exists:departamentos,id',
            'nombre' => 'required|string|max:100',
            'codigo' => 'required|string|max:10|unique:provincias,codigo',
        ]);

        Provincia::create($datos);

        return redirect()->route('panel.zonas.provincias.index')->with('exito', 'Provincia registrada correctamente.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Provincia $provincia): RedirectResponse
    {
        $datos = $request->validate([
            'departamento_id' => 'required|exists:departamentos,id',
            'nombre' => 'required|string|max:100',
            'codigo' => ['required', 'string', 'max:10', Rule::unique('provincias', 'codigo')->ignore($provincia->id)],
        ]);

        $provincia->update($datos);

        return redirect()->route('panel.zonas.provincias.index')->with('exito', 'Provincia actualizada correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Provincia $provincia): RedirectResponse
    {
        if ($provincia->distritos()->exists()) {
            return back()->with('error', 'No se puede eliminar una provincia que tiene distritos registrados.');
        }

        $provincia->delete();

        return redirect()->route('panel.zonas.provincias.index')->with('exito', 'Provincia eliminada correctamente.');
    }
}
