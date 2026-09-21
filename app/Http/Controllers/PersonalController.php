<?php

namespace App\Http\Controllers;

use App\Models\Funcion;
use App\Models\Personal;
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
            ->when($busqueda !== '', function ($consulta) use ($busqueda) {
                $consulta->where(function ($filtro) use ($busqueda) {
                    $filtro->where('nombre', 'like', "%{$busqueda}%")
                        ->orWhere('dni', 'like', "%{$busqueda}%");
                });
            })
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        return view('panel.personal.listado.Index', ['personal' => $personal, 'busqueda' => $busqueda]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('panel.personal.listado.Create', ['funciones' => Funcion::orderBy('nombre')->get()]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate($this->reglas());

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
     * Show the form for editing the specified resource.
     */
    public function edit(Personal $personal): View
    {
        return view('panel.personal.listado.Edit', [
            'personal' => $personal,
            'funciones' => Funcion::orderBy('nombre')->get(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Personal $personal): RedirectResponse
    {
        $datos = $request->validate($this->reglas($personal));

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
     * @return array<string, mixed>
     */
    private function reglas(?Personal $personal = null): array
    {
        return [
            'nombre' => 'required|string|max:150',
            'dni' => ['required', 'digits:8', Rule::unique('personal', 'dni')->ignore($personal?->id)],
            'licencia' => ['nullable', 'string', 'max:20', Rule::unique('personal', 'licencia')->ignore($personal?->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('personal', 'email')->ignore($personal?->id)],
            'direccion' => 'nullable|string|max:255',
            'fecha_nacimiento' => 'required|date|before:today',
            'funcion_id' => 'required|exists:funciones,id',
            'imagen' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    private function eliminarImagen(Personal $personal): void
    {
        if ($personal->imagen) {
            Storage::disk('public')->delete($personal->imagen);
        }
    }
}
