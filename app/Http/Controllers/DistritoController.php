<?php

namespace App\Http\Controllers;

use App\Models\Departamento;
use App\Models\Distrito;
use App\Models\Provincia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DistritoController extends Controller
{
    /**
     * La vista carga los distritos por AJAX y DataTables los pagina en el navegador.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'data' => Distrito::with(['departamento', 'provincia'])->orderBy('nombre')->get()->map(fn (Distrito $distrito): array => [
                    'id' => $distrito->id,
                    'nombre' => $distrito->nombre,
                    'codigo' => $distrito->codigo,
                    'departamento_id' => $distrito->departamento_id,
                    'provincia_id' => $distrito->provincia_id,
                    'departamento' => $distrito->departamento->nombre,
                    'provincia' => $distrito->provincia->nombre,
                    'creacion' => [
                        'mostrar' => $distrito->created_at?->format('d/m/Y H:i') ?? '',
                        'ordenar' => $distrito->created_at?->getTimestamp() ?? 0,
                    ],
                    'actualizacion' => [
                        'mostrar' => $distrito->updated_at?->format('d/m/Y H:i') ?? '',
                        'ordenar' => $distrito->updated_at?->getTimestamp() ?? 0,
                    ],
                    'actualizar_url' => route('panel.zonas.distritos.update', $distrito),
                    'eliminar_url' => route('panel.zonas.distritos.destroy', $distrito),
                ]),
            ]);
        }

        return view('panel.zonas.distritos.Index', [
            'departamentos' => Departamento::orderBy('nombre')->get(),
            'provincias' => Provincia::orderBy('nombre')->get(),
        ]);
    }

    /**
     * Registra un distrito nuevo.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        Distrito::create($this->datosValidados($request));

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Distrito registrado correctamente.'], 201);
        }

        return redirect()
            ->route('panel.zonas.distritos.index')
            ->with('exito', 'Distrito registrado correctamente.');
    }

    /**
     * Actualiza el distrito indicado.
     */
    public function update(Request $request, Distrito $distrito): RedirectResponse|JsonResponse
    {
        $distrito->update($this->datosValidados($request, $distrito));

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Distrito actualizado correctamente.']);
        }

        return redirect()
            ->route('panel.zonas.distritos.index')
            ->with('exito', 'Distrito actualizado correctamente.');
    }

    /**
     * Elimina el distrito indicado, solo si no tiene zonas de servicio
     * (si se borrara, la base de datos borraría también sus zonas).
     */
    public function destroy(Request $request, Distrito $distrito): RedirectResponse|JsonResponse
    {
        if ($distrito->zonas()->exists()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'No se puede eliminar: el distrito tiene zonas de servicio registradas.'], 422);
            }

            return redirect()
                ->route('panel.zonas.distritos.index')
                ->with('error', 'No se puede eliminar: el distrito tiene zonas de servicio registradas.');
        }

        $distrito->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Distrito eliminado correctamente.']);
        }

        return redirect()
            ->route('panel.zonas.distritos.index')
            ->with('exito', 'Distrito eliminado correctamente.');
    }

    /**
     * Reglas compartidas por el registro y la edición. La provincia debe ser del departamento elegido
     * y el nombre no se repite dentro de la misma provincia.
     *
     * @return array<string, mixed>
     */
    private function datosValidados(Request $request, ?Distrito $distrito = null): array
    {
        $codigoUnico = 'unique:distritos,codigo'.($distrito ? ','.$distrito->id : '');

        return $request->validate([
            'departamento_id' => ['required', 'exists:departamentos,id'],
            'provincia_id' => [
                'required',
                Rule::exists('provincias', 'id')->where('departamento_id', $request->input('departamento_id')),
            ],
            'nombre' => [
                'required', 'string', 'max:100',
                Rule::unique('distritos', 'nombre')->where('provincia_id', $request->input('provincia_id'))->ignore($distrito?->id),
            ],
            'codigo' => ['required', 'string', 'max:10', $codigoUnico],
        ], [
            'nombre.unique' => 'Ya existe un distrito con ese nombre en la provincia.',
        ]);
    }
}
