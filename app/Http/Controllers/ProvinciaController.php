<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\Departamento;
use App\Models\Provincia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProvinciaController extends Controller
{
    use RespondeTabla;

    /**
     * Listado para DataTables: la página carga vacía y la tabla pide los datos en JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['data' => Provincia::with('departamento')->withCount('distritos')->orderBy('nombre')->get()->map(fn (Provincia $provincia): array => [
                ...$provincia->only(['id', 'nombre', 'codigo', 'departamento_id', 'distritos_count']),
                'departamento' => $provincia->departamento->nombre,
                'distritos' => $provincia->distritos_count,
                'creado' => $provincia->created_at->format('d/m/Y'),
                'actualizado' => $provincia->updated_at->format('d/m/Y'),
                'actualizar_url' => route('panel.zonas.provincias.update', $provincia),
                'eliminar_url' => route('panel.zonas.provincias.destroy', $provincia),
            ])]);
        }

        return view('panel.zonas.provincias.Index', [
            'departamentos' => Departamento::orderBy('nombre')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'departamento_id' => 'required|exists:departamentos,id',
            'nombre' => 'required|string|max:100',
            'codigo' => 'required|string|max:10|unique:provincias,codigo',
        ]);

        Provincia::create($datos);

        return $this->responderPanel($request, 'Provincia registrada correctamente.', 'panel.zonas.provincias.index', 201);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Provincia $provincia): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'departamento_id' => 'required|exists:departamentos,id',
            'nombre' => 'required|string|max:100',
            'codigo' => ['required', 'string', 'max:10', Rule::unique('provincias', 'codigo')->ignore($provincia->id)],
        ]);

        $provincia->update($datos);

        return $this->responderPanel($request, 'Provincia actualizada correctamente.', 'panel.zonas.provincias.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Provincia $provincia): RedirectResponse|JsonResponse
    {
        if ($provincia->distritos()->exists()) {
            return $this->responderPanel($request, 'No se puede eliminar una provincia que tiene distritos registrados.', null, 422);
        }

        $provincia->delete();

        return $this->responderPanel($request, 'Provincia eliminada correctamente.', 'panel.zonas.provincias.index');
    }
}
