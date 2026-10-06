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

        if ($request->ajax()) {
            return view('panel.personal.listado._tabla', ['personal' => $personal]);
        }

        return view('panel.personal.listado.Index', [
            'personal' => $personal,
            'busqueda' => $busqueda,
            'funciones' => Funcion::orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $request->validate($this->reglas($request));
        $datos = $this->conContrasena($datos);

        DB::transaction(function () use ($request, $datos) {
            $datos['imagen'] = $request->file('imagen')->store('personal', 'public');

            Personal::create($datos);
        });

        if ($request->wantsJson()) {
            return response()->json(['mensaje' => 'Personal registrado correctamente.']);
        }

        return redirect()->route('panel.personal.listado.index')->with('exito', 'Personal registrado correctamente.');
    }

    public function update(Request $request, Personal $personal): RedirectResponse|JsonResponse
    {
        $datos = $request->validate($this->reglas($request, $personal));
        $datos = $this->conContrasena($datos, $personal);

        if ($request->hasFile('imagen')) {
            $this->eliminarImagen($personal);
            $datos['imagen'] = $request->file('imagen')->store('personal', 'public');
        } else {
            unset($datos['imagen']);
        }

        $personal->update($datos);

        if ($request->wantsJson()) {
            return response()->json(['mensaje' => 'Personal actualizado correctamente.']);
        }

        return redirect()->route('panel.personal.listado.index')->with('exito', 'Personal actualizado correctamente.');
    }

    /**
     * Si la función no requiere cuenta, la persona se queda sin contraseña (no puede iniciar
     * sesión). Si la requiere y no mandaron una nueva al editar, se conserva la que ya tenía.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function conContrasena(array $datos, ?Personal $personal = null): array
    {
        if (! $this->requiereCuenta($datos['funcion_id'])) {
            $datos['password'] = null;

            return $datos;
        }

        if ($datos['password'] === null) {
            unset($datos['password']);
        }

        return $datos;
    }

    public function actualizarFoto(Request $request, Personal $personal): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'imagen' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $this->eliminarImagen($personal);
        $personal->update(['imagen' => $request->file('imagen')->store('personal', 'public')]);

        if ($request->wantsJson()) {
            return response()->json(['url' => $personal->urlImagen()]);
        }

        return back()->with('exito', 'Foto actualizada correctamente.');
    }

    public function destroy(Personal $personal): RedirectResponse
    {
        // Es un borrado lógico: se puede restaurar, así que conserva la foto.
        $personal->delete();

        return redirect()->route('panel.personal.listado.index')->with('exito', 'Personal eliminado correctamente.');
    }

    public function cambiarEstado(Request $request, Personal $personal): RedirectResponse|JsonResponse
    {
        $personal->update(['activo' => ! $personal->activo]);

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

    private function requiereCuenta(mixed $funcionId): bool
    {
        return Funcion::whereKey($funcionId)->value('requiere_cuenta') ?? false;
    }

    private function reglas(Request $request, ?Personal $personal = null): array
    {
        $esConductor = $this->esConductor($request->input('funcion_id'));
        $requiereCuenta = $this->requiereCuenta($request->input('funcion_id'));

        return [
            'nombres' => 'required|string|max:150',
            'apellido_paterno' => 'required|string|max:100',
            'apellido_materno' => 'required|string|max:100',
            'dni' => ['required', 'digits:8', Rule::unique('personal', 'dni')->ignore($personal?->id)],
            'licencia' => [
                Rule::requiredIf($esConductor),
                'nullable',
                'regex:/^[A-Z]\d{8}$/',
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
            'password' => [Rule::requiredIf($requiereCuenta && $personal?->password === null), 'nullable', 'string', 'min:6'],
            'imagen' => [Rule::requiredIf($personal === null), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
