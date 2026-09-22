<?php

namespace App\Http\Controllers;

use App\Models\Departamento;
use App\Models\Distrito;
use App\Models\Provincia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DistritoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $distritos = Distrito::with(['departamento', 'provincia'])
            ->when($request->string('buscar')->trim()->value(), function ($consulta, string $termino) {
                $consulta->where(function ($filtro) use ($termino) {
                    $filtro->where('nombre', 'like', "%{$termino}%")
                        ->orWhere('codigo', 'like', "%{$termino}%");
                });
            })
            ->when($request->integer('departamento_id'), fn ($consulta, int $id) => $consulta->where('departamento_id', $id))
            ->when($request->integer('provincia_id'), fn ($consulta, int $id) => $consulta->where('provincia_id', $id))
            ->orderBy('nombre')
            ->paginate(20)
            ->withQueryString();

        return view('panel.zonas.distritos.Index', [
            'distritos' => $distritos,
            'departamentos' => Departamento::orderBy('nombre')->get(),
            'provincias' => Provincia::orderBy('nombre')->get(),
            'provinciasFiltro' => Provincia::when($request->integer('departamento_id'), fn ($consulta, int $id) => $consulta->where('departamento_id', $id))
                ->orderBy('nombre')
                ->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate($this->reglas($request));

        Distrito::create($datos);

        return redirect()->route('panel.zonas.distritos.index')->with('exito', 'Distrito registrado correctamente.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Distrito $distrito): RedirectResponse
    {
        $distrito->update($request->validate($this->reglas($request, $distrito)));

        return redirect()->route('panel.zonas.distritos.index')->with('exito', 'Distrito actualizado correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Distrito $distrito): RedirectResponse
    {
        $distrito->delete();

        return redirect()->route('panel.zonas.distritos.index')->with('exito', 'Distrito eliminado correctamente.');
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
