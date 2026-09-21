<?php

namespace App\Http\Controllers;

use App\Models\Funcion;
use App\Models\Personal;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PersonalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q'));

        $personal = Personal::with('funcion')
            ->when($busqueda !== '', fn ($consulta) => $consulta->buscar($busqueda))
            ->ordenado()
            ->paginate(10)
            ->withQueryString();

        return view('panel.personal.listado.Index', [
            'personal' => $personal,
            'busqueda' => $busqueda,
            'funciones' => Funcion::orderBy('nombre')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate($this->reglas($request));

        if ($request->hasFile('imagen')) {
            $datos['imagen'] = $request->file('imagen')->store('personal', 'public');
        }

        Personal::create($datos);

        return redirect()->route('panel.personal.listado.index')->with('exito', 'Personal registrado correctamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Personal $personal): View
    {
        $personal->load([
            'funcion',
            'contratos' => fn ($contratos) => $contratos->latest('fecha_inicio'),
            'vacaciones' => fn ($vacaciones) => $vacaciones->latest('anio'),
        ]);

        return view('panel.personal.listado.Show', ['personal' => $personal]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Personal $personal): RedirectResponse
    {
        $datos = $request->validate($this->reglas($request, $personal));

        if ($request->hasFile('imagen')) {
            $this->eliminarImagen($personal);
            $datos['imagen'] = $request->file('imagen')->store('personal', 'public');
        } else {
            unset($datos['imagen']);
        }

        $personal->update($datos);

        return redirect()->route('panel.personal.listado.index')->with('exito', 'Personal actualizado correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Personal $personal): RedirectResponse
    {
        $this->eliminarImagen($personal);
        $personal->delete();

        return redirect()->route('panel.personal.listado.index')->with('exito', 'Personal eliminado correctamente.');
    }

    /**
     * Número, clase y categoría de la licencia son obligatorios cuando la función elegida es Conductor.
     *
     * @return array<string, mixed>
     */
    private function reglas(Request $request, ?Personal $personal = null): array
    {
        $esConductor = $this->esConductor($request->input('funcion_id'));

        return [
            'nombres' => 'required|string|max:150',
            'apellido_paterno' => 'required|string|max:100',
            'apellido_materno' => 'required|string|max:100',
            'dni' => ['required', 'digits:8', Rule::unique('personal', 'dni')->ignore($personal?->id)],
            'licencia' => [
                Rule::requiredIf($esConductor),
                'nullable',
                'string',
                'max:20',
                Rule::unique('personal', 'licencia')->ignore($personal?->id),
            ],
            'licencia_clase' => [
                Rule::requiredIf($esConductor),
                'nullable',
                Rule::in(array_keys(Personal::CLASES_DE_LICENCIA)),
            ],
            'licencia_categoria' => [
                Rule::requiredIf($esConductor),
                'nullable',
                Rule::in(Personal::categoriasDeLicencia()),
                function (string $atributo, mixed $categoria, Closure $fallar) use ($request) {
                    $clase = $request->input('licencia_clase');

                    if (isset(Personal::CLASES_DE_LICENCIA[$clase]) && ! array_key_exists($categoria, Personal::CLASES_DE_LICENCIA[$clase])) {
                        $fallar("La categoría {$categoria} no existe en la clase {$clase}.");
                    }
                },
            ],
            'email' => ['required', 'email', 'max:150', Rule::unique('personal', 'email')->ignore($personal?->id)],
            'direccion' => 'nullable|string|max:255',
            'fecha_nacimiento' => 'required|date|before:today',
            'funcion_id' => 'required|exists:funciones,id',
            'imagen' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    private function esConductor(mixed $funcionId): bool
    {
        return Funcion::whereKey($funcionId)->where('nombre', 'Conductor')->exists();
    }

    private function eliminarImagen(Personal $personal): void
    {
        if ($personal->imagen) {
            Storage::disk('public')->delete($personal->imagen);
        }
    }
}
