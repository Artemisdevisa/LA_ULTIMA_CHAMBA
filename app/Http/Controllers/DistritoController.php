<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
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
    use RespondeTabla;

    /**
     * Listado para DataTables: la página carga vacía y la tabla pide los datos en JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['data' => Distrito::with(['departamento', 'provincia'])->orderBy('nombre')->get()->map(fn (Distrito $distrito): array => [
                ...$distrito->only(['id', 'nombre', 'codigo', 'departamento_id', 'provincia_id']),
                'provincia' => $distrito->provincia->nombre,
                'departamento' => $distrito->departamento->nombre,
                'creado' => $distrito->created_at->format('d/m/Y'),
                'actualizado' => $distrito->updated_at->format('d/m/Y'),
                'actualizar_url' => route('panel.zonas.distritos.update', $distrito),
                'eliminar_url' => route('panel.zonas.distritos.destroy', $distrito),
            ])]);
        }

        return view('panel.zonas.distritos.Index', [
            'departamentos' => Departamento::orderBy('nombre')->get(),
            'provincias' => Provincia::orderBy('nombre')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $request->validate($this->reglas($request));

        Distrito::create($datos);

        return $this->responderPanel($request, 'Distrito registrado correctamente.', 'panel.zonas.distritos.index', 201);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Distrito $distrito): RedirectResponse|JsonResponse
    {
        $distrito->update($request->validate($this->reglas($request, $distrito)));

        return $this->responderPanel($request, 'Distrito actualizado correctamente.', 'panel.zonas.distritos.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Distrito $distrito): RedirectResponse|JsonResponse
    {
        $distrito->delete();

        return $this->responderPanel($request, 'Distrito eliminado correctamente.', 'panel.zonas.distritos.index');
    }

    /**
     * La provincia seleccionada debe pertenecer al departamento seleccionado.
     *
     * @return array<string, array<int, mixed>>
     */
    private function reglas(Request $request, ?Distrito $distrito = null): array
    {
        return [
            'departamento_id' => ['required', 'exists:departamentos,id'],
            'provincia_id' => [
                'required',
                Rule::exists('provincias', 'id')->where('departamento_id', $request->input('departamento_id')),
            ],
            'nombre' => ['required', 'string', 'max:100'],
            'codigo' => ['required', 'string', 'max:10', Rule::unique('distritos', 'codigo')->ignore($distrito?->id)],
        ];
    }
}
