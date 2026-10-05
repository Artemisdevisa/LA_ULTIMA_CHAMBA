<?php

namespace App\Http\Controllers;

use App\Models\Funcion;
use App\Models\Personal;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PersonalController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q'));

        $personal = Personal::with(['funcion', 'contratos', 'vacaciones'])
            ->when($busqueda !== '', fn ($consulta) => $consulta->buscar($busqueda))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('panel.personal.listado.Index', [
            'personal' => $personal,
            'busqueda' => $busqueda,
            'funciones' => Funcion::orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate($this->reglas($request));
        $contrasena = $datos['password'];
        unset($datos['password']);

        DB::transaction(function () use ($request, $datos, $contrasena) {
            $datos['imagen'] = $request->file('imagen')->store('personal', 'public');

            $personal = Personal::create($datos);
            $this->sincronizarCuenta($personal, $contrasena);
        });

        return redirect()->route('panel.personal.listado.index')->with('exito', 'Personal registrado correctamente.');
    }

    public function update(Request $request, Personal $personal): RedirectResponse
    {
        $datos = $request->validate($this->reglas($request, $personal));
        $contrasena = $datos['password'] ?? null;
        unset($datos['password']);

        if ($request->hasFile('imagen')) {
            $this->eliminarImagen($personal);
            $datos['imagen'] = $request->file('imagen')->store('personal', 'public');
        } else {
            unset($datos['imagen']);
        }

        DB::transaction(function () use ($personal, $datos, $contrasena) {
            $personal->update($datos);
            $this->sincronizarCuenta($personal, $contrasena);
        });

        return redirect()->route('panel.personal.listado.index')->with('exito', 'Personal actualizado correctamente.');
    }

    private function sincronizarCuenta(Personal $personal, ?string $contrasena): void
    {
        $cuenta = [
            'name' => trim($personal->nombres.' '.$personal->apellido_paterno),
            'email' => $personal->email,
            'activo' => $personal->activo,
        ];

        if ($contrasena !== null) {
            $cuenta['password'] = $contrasena;
        }

        if ($personal->usuario) {
            $personal->usuario->update($cuenta);

            return;
        }

        $personal->usuario()->create($cuenta);
    }

    public function destroy(Personal $personal): RedirectResponse
    {
        $personal->usuario?->update(['activo' => false]);
        $this->eliminarImagen($personal);
        $personal->delete();

        return redirect()->route('panel.personal.listado.index')->with('exito', 'Personal eliminado correctamente.');
    }

    public function cambiarEstado(Request $request, Personal $personal): RedirectResponse|JsonResponse
    {
        $personal->update(['activo' => ! $personal->activo]);
        $personal->usuario?->update(['activo' => $personal->activo]);

        if ($request->wantsJson()) {
            return response()->json(['activo' => $personal->activo]);
        }

        return back()->with('exito', $personal->activo ? 'Personal activado correctamente.' : 'Personal desactivado correctamente.');
    }

    private function eliminarImagen(Personal $personal): void
    {
        if ($personal->imagen) {
            Storage::disk('public')->delete($personal->imagen);
        }
    }

    private function esConductor(mixed $funcionId): bool
    {
        return Funcion::whereKey($funcionId)->where('nombre', 'Conductor')->exists();
    }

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
                Rule::in(Personal::CLASES_DE_LICENCIA),
            ],
            'licencia_categoria' => [
                Rule::requiredIf($esConductor),
                'nullable',
                Rule::in(array_keys(Personal::CATEGORIAS_DE_LICENCIA)),
                function (string $atributo, mixed $categoria, Closure $fallar) use ($request) {
                    $clase = $request->input('licencia_clase');
                    $clasesDeLaCategoria = Personal::CATEGORIAS_DE_LICENCIA[$categoria] ?? [];

                    if ($clase && ! in_array($clase, $clasesDeLaCategoria)) {
                        $fallar("La categoría {$categoria} no existe en la clase {$clase}.");
                    }
                },
            ],
            'email' => ['required', 'email', 'max:150', Rule::unique('personal', 'email')->ignore($personal?->id)],
            'telefono' => 'nullable|digits:9',
            'direccion' => 'required|string|min:10|max:255',
            'fecha_nacimiento' => 'required|date|before_or_equal:'.now()->subYears(18)->toDateString(),
            'funcion_id' => 'required|exists:funciones,id',
            'activo' => 'required|boolean',
            'password' => [Rule::requiredIf($personal?->usuario === null), 'nullable', 'string', 'min:6'],
            'imagen' => [Rule::requiredIf($personal === null), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
