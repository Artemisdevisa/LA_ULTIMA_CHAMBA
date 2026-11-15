<?php

namespace App\Http\Controllers;

use App\Models\Departamento;
use App\Models\Provincia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProvinciaController extends Controller
{
    /**
     * La vista carga las provincias por AJAX y DataTables las pagina en el navegador.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'data' => Provincia::with('departamento')->withCount('distritos')->orderBy('nombre')->get()->map(fn (Provincia $provincia): array => [
                    'id' => $provincia->id,
                    'nombre' => $provincia->nombre,
                    'codigo' => $provincia->codigo,
                    'departamento_id' => $provincia->departamento_id,
                    'departamento' => $provincia->departamento->nombre,
                    'distritos_count' => $provincia->distritos_count,
                    'creacion' => [
                        'mostrar' => $provincia->created_at?->format('d/m/Y H:i') ?? '',
                        'ordenar' => $provincia->created_at?->getTimestamp() ?? 0,
                    ],
                    'actualizacion' => [
                        'mostrar' => $provincia->updated_at?->format('d/m/Y H:i') ?? '',
                        'ordenar' => $provincia->updated_at?->getTimestamp() ?? 0,
                    ],
                    'actualizar_url' => route('panel.zonas.provincias.update', $provincia),
                    'eliminar_url' => route('panel.zonas.provincias.destroy', $provincia),
                ]),
            ]);
        }

        return view('panel.zonas.provincias.Index', [
            'departamentos' => Departamento::orderBy('nombre')->get(),
        ]);
    }

    /**
     * Registra una provincia nueva.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        Provincia::create($this->datosValidados($request));

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Provincia registrada correctamente.'], 201);
        }

        return redirect()
            ->route('panel.zonas.provincias.index')
            ->with('exito', 'Provincia registrada correctamente.');
    }

    /**
     * Actualiza la provincia indicada. Si cambia de departamento, sus distritos se mueven con ella
     * (la tabla distritos también guarda el departamento).
     */
    public function update(Request $request, Provincia $provincia): RedirectResponse|JsonResponse
    {
        $provincia->update($this->datosValidados($request, $provincia));
        $provincia->distritos()->update(['departamento_id' => $provincia->departamento_id]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Provincia actualizada correctamente.']);
        }

        return redirect()
            ->route('panel.zonas.provincias.index')
            ->with('exito', 'Provincia actualizada correctamente.');
    }

    /**
     * Elimina la provincia indicada, solo si no tiene distritos.
     */
    public function destroy(Request $request, Provincia $provincia): RedirectResponse|JsonResponse
    {
        if ($provincia->distritos()->exists()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'No se puede eliminar: la provincia tiene distritos registrados.'], 422);
            }

            return redirect()
                ->route('panel.zonas.provincias.index')
                ->with('error', 'No se puede eliminar: la provincia tiene distritos registrados.');
        }

        $provincia->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Provincia eliminada correctamente.']);
        }

        return redirect()
            ->route('panel.zonas.provincias.index')
            ->with('exito', 'Provincia eliminada correctamente.');
    }

    /**
     * Reglas compartidas por el registro y la edición. El nombre no se repite dentro del mismo departamento.
     *
     * @return array<string, mixed>
     */
    private function datosValidados(Request $request, ?Provincia $provincia = null): array
    {
        $codigoUnico = 'unique:provincias,codigo'.($provincia ? ','.$provincia->id : '');

        return $request->validate([
            'departamento_id' => ['required', 'exists:departamentos,id'],
            'nombre' => [
                'required', 'string', 'max:100',
                Rule::unique('provincias', 'nombre')->where('departamento_id', $request->input('departamento_id'))->ignore($provincia?->id),
            ],
            'codigo' => ['required', 'string', 'max:10', $codigoUnico],
        ], [
            'nombre.unique' => 'Ya existe una provincia con ese nombre en el departamento.',
        ]);
    }
}
