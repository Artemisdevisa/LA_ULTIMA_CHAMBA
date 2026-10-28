<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\Departamento;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartamentoController extends Controller
{
    use RespondeTabla;

    /**
     * Listado para DataTables: la página carga vacía y la tabla pide los datos en JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['data' => Departamento::withCount('provincias')->orderBy('nombre')->get()->map(fn (Departamento $departamento): array => [
                ...$departamento->only(['id', 'nombre', 'codigo', 'provincias_count']),
                'provincias' => $departamento->provincias_count,
                'creado' => $departamento->created_at->format('d/m/Y'),
                'actualizado' => $departamento->updated_at->format('d/m/Y'),
                'actualizar_url' => route('panel.zonas.departamentos.update', $departamento),
                'eliminar_url' => route('panel.zonas.departamentos.destroy', $departamento),
            ])]);
        }

        return view('panel.zonas.departamentos.Index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:150|unique:departamentos,nombre',
            'codigo' => 'required|string|max:10|unique:departamentos,codigo',
        ]);

        Departamento::create($datos);

        return $this->responderPanel($request, 'Departamento registrado correctamente.', 'panel.zonas.departamentos.index', 201);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Departamento $departamento): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:150', Rule::unique('departamentos', 'nombre')->ignore($departamento->id)],
            'codigo' => ['required', 'string', 'max:10', Rule::unique('departamentos', 'codigo')->ignore($departamento->id)],
        ]);

        $departamento->update($datos);

        return $this->responderPanel($request, 'Departamento actualizado correctamente.', 'panel.zonas.departamentos.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Departamento $departamento): RedirectResponse|JsonResponse
    {
        if ($departamento->provincias()->exists()) {
            return $this->responderPanel($request, 'No se puede eliminar un departamento que tiene provincias registradas.', null, 422);
        }

        $departamento->delete();

        return $this->responderPanel($request, 'Departamento eliminado correctamente.', 'panel.zonas.departamentos.index');
    }
}
