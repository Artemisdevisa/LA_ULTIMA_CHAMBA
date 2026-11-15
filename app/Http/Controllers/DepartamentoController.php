<?php

namespace App\Http\Controllers;

use App\Models\Departamento;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartamentoController extends Controller
{
    /**
     * La vista carga los departamentos por AJAX y DataTables los pagina en el navegador.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'data' => Departamento::withCount('provincias')->orderBy('nombre')->get()->map(fn (Departamento $departamento): array => [
                    'id' => $departamento->id,
                    'nombre' => $departamento->nombre,
                    'codigo' => $departamento->codigo,
                    'provincias_count' => $departamento->provincias_count,
                    'creacion' => [
                        'mostrar' => $departamento->created_at?->format('d/m/Y H:i') ?? '',
                        'ordenar' => $departamento->created_at?->getTimestamp() ?? 0,
                    ],
                    'actualizacion' => [
                        'mostrar' => $departamento->updated_at?->format('d/m/Y H:i') ?? '',
                        'ordenar' => $departamento->updated_at?->getTimestamp() ?? 0,
                    ],
                    'actualizar_url' => route('panel.zonas.departamentos.update', $departamento),
                    'eliminar_url' => route('panel.zonas.departamentos.destroy', $departamento),
                ]),
            ]);
        }

        return view('panel.zonas.departamentos.Index');
    }

    /**
     * Registra un departamento nuevo.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        Departamento::create($this->datosValidados($request));

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Departamento registrado correctamente.'], 201);
        }

        return redirect()
            ->route('panel.zonas.departamentos.index')
            ->with('exito', 'Departamento registrado correctamente.');
    }

    /**
     * Actualiza el departamento indicado.
     */
    public function update(Request $request, Departamento $departamento): RedirectResponse|JsonResponse
    {
        $departamento->update($this->datosValidados($request, $departamento));

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Departamento actualizado correctamente.']);
        }

        return redirect()
            ->route('panel.zonas.departamentos.index')
            ->with('exito', 'Departamento actualizado correctamente.');
    }

    /**
     * Elimina el departamento indicado, solo si no tiene provincias.
     */
    public function destroy(Request $request, Departamento $departamento): RedirectResponse|JsonResponse
    {
        if ($departamento->provincias()->exists()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'No se puede eliminar: el departamento tiene provincias registradas.'], 422);
            }

            return redirect()
                ->route('panel.zonas.departamentos.index')
                ->with('error', 'No se puede eliminar: el departamento tiene provincias registradas.');
        }

        $departamento->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Departamento eliminado correctamente.']);
        }

        return redirect()
            ->route('panel.zonas.departamentos.index')
            ->with('exito', 'Departamento eliminado correctamente.');
    }

    /**
     * Reglas compartidas por el registro y la edición.
     *
     * @return array<string, mixed>
     */
    private function datosValidados(Request $request, ?Departamento $departamento = null): array
    {
        $nombreUnico = 'unique:departamentos,nombre'.($departamento ? ','.$departamento->id : '');
        $codigoUnico = 'unique:departamentos,codigo'.($departamento ? ','.$departamento->id : '');

        return $request->validate([
            'nombre' => ['required', 'string', 'max:150', $nombreUnico],
            'codigo' => ['required', 'string', 'max:10', $codigoUnico],
        ]);
    }
}
