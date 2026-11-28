<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Http\Controllers\Concerns\ValidaCampos;
use App\Models\Funcion;
use App\Models\GrupoPersonal;
use App\Models\Personal;
use App\Models\Recorrido;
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
    use RespondeTabla;
    use ValidaCampos;

    /**
     * Listado para DataTables: la página carga vacía y la tabla pide los datos en JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['data' => Personal::with(['funcion', 'contratos', 'vacaciones'])->latest('id')->get()
                ->map(fn (Personal $persona): array => [
                    // Solo los datos de la persona (sin las relaciones cargadas para el detalle).
                    ...$persona->attributesToArray(),
                    'activo' => (int) $persona->activo,
                    'estado' => $persona->activo,
                    'imagen_url' => $persona->urlImagen(),
                    'nombre' => $persona->nombre_completo,
                    'funcion_nombre' => $persona->funcion->nombre,
                    'detalle' => $persona->resumenParaDetalle(),
                    'actualizar_url' => route('panel.personal.listado.update', $persona),
                    'eliminar_url' => route('panel.personal.listado.destroy', $persona),
                    'estado_url' => route('panel.personal.listado.estado', $persona),
                ])]);
        }

        return view('panel.personal.listado.Index', [
            'funciones' => Funcion::orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $request->validate($this->reglas($request->all()), $this->mensajesDeValidacion());
        $datos = $this->conContrasena($datos);
        // El estado se cambia desde la fila del listado; quien se registra empieza activo
        $datos['activo'] ??= true;

        DB::transaction(function () use ($request, $datos) {
            $datos['imagen'] = $request->file('imagen')->store('personal', 'public');

            Personal::create($datos);
        });

        return $this->responderPersonal($request, 'Personal registrado correctamente.', 'panel.personal.listado.index');
    }

    public function update(Request $request, Personal $personal): RedirectResponse|JsonResponse
    {
        $datos = $request->validate($this->reglas($request->all(), $personal), $this->mensajesDeValidacion());
        $datos = $this->conContrasena($datos);

        if ($request->hasFile('imagen')) {
            $this->eliminarImagen($personal);
            $datos['imagen'] = $request->file('imagen')->store('personal', 'public');
        } else {
            unset($datos['imagen']);
        }

        $personal->update($datos);

        return $this->responderPersonal($request, 'Personal actualizado correctamente.', 'panel.personal.listado.index');
    }

    /**
     * Solo el personal cuya función necesita cuenta trae contraseña obligatoria. Si al editar
     * no mandaron una nueva, se conserva la que ya tenía (si alguna vez tuvo).
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function conContrasena(array $datos): array
    {
        if (($datos['password'] ?? null) === null) {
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

    public function destroy(Request $request, Personal $personal): RedirectResponse|JsonResponse
    {
        // No se elimina mientras tenga días de recolección sin completar (hoy o después, o uno en curso)
        $diasSinCompletar = Recorrido::whereIn('estado', ['pendiente', 'en_curso'])
            ->where(fn ($consulta) => $consulta->where('estado', 'en_curso')->orWhereDate('fecha_ejecucion', '>=', today()))
            ->where(fn ($consulta) => $consulta
                ->where('conductor_id', $personal->id)
                ->orWhereHas('ayudantes', fn ($ayudantes) => $ayudantes->whereKey($personal->id)))
            ->count();

        if ($diasSinCompletar > 0) {
            return $this->responderPanel($request, "No se puede eliminar: {$personal->nombre_legible} tiene {$diasSinCompletar} día(s) de recolección sin completar. Reemplázalo en Cambios o espera a que se completen.", 'panel.personal.listado.index', 422);
        }

        if ($aviso = $this->avisoDeGrupos($personal)) {
            return $this->responderPanel($request, "No se puede eliminar: {$aviso}", 'panel.personal.listado.index', 422);
        }

        // Es un borrado lógico: se puede restaurar, así que conserva la foto.
        $personal->delete();

        return $this->responderPanel($request, 'Personal eliminado correctamente.', 'panel.personal.listado.index');
    }

    public function cambiarEstado(Request $request, Personal $personal): RedirectResponse|JsonResponse
    {
        $personal->update(['activo' => ! $personal->activo]);

        $mensaje = $personal->activo ? 'Personal activado correctamente.' : 'Personal desactivado correctamente.';
        $aviso = $personal->activo ? null : $this->avisoDeGrupos($personal);

        return $request->expectsJson()
            ? response()->json(['message' => $mensaje, 'activo' => $personal->activo, 'aviso' => $aviso])
            : $this->responderPanel($request, trim($mensaje.' '.$aviso));
    }

    /**
     * Si la persona está en grupos de personal activos, el texto que avisa que hay que reemplazarla
     * allí (con ella el grupo ya no puede generar programaciones). Null si no está en ninguno.
     */
    private function avisoDeGrupos(Personal $personal): ?string
    {
        $grupos = GrupoPersonal::where('activo', true)
            ->where(fn ($consulta) => $consulta
                ->where('conductor_id', $personal->id)
                ->orWhereHas('ayudantes', fn ($ayudantes) => $ayudantes->whereKey($personal->id)))
            ->pluck('nombre');

        if ($grupos->isEmpty()) {
            return null;
        }

        return "{$personal->nombre_legible} está en ".($grupos->count() === 1 ? 'el grupo ' : 'los grupos ')
            .$grupos->map(fn ($nombre) => "«{$nombre}»")->implode(', ')
            .'. Reemplázalo allí para que el grupo pueda seguir programando.';
    }

    /**
     * Igual que responderPanel, pero el JSON trae también "mensaje" (la pantalla de personal lo usaba antes).
     */
    private function responderPersonal(Request $request, string $mensaje, string $ruta, int $estado = 200): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $mensaje, 'mensaje' => $mensaje], $estado)
            : $this->responderPanel($request, $mensaje, $ruta, $estado);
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
        return (bool) Funcion::whereKey($funcionId)->value('requiere_cuenta');
    }

    /**
     * Reglas de cada campo. $valores trae lo que hay en el formulario (las de la licencia dependen de la función y de la clase).
     *
     * @param  array<string, mixed>  $valores
     * @return array<string, mixed>
     */
    private function reglas(array $valores, ?Personal $personal = null): array
    {
        $esConductor = $this->esConductor($valores['funcion_id'] ?? null);
        $requiereCuenta = $this->requiereCuenta($valores['funcion_id'] ?? null);

        return [
            'nombres' => ['required', 'string', 'max:150', 'regex:/^[\p{L}\s\'-]+$/u'],
            'apellido_paterno' => ['required', 'string', 'max:100', 'regex:/^[\p{L}\s\'-]+$/u'],
            'apellido_materno' => ['required', 'string', 'max:100', 'regex:/^[\p{L}\s\'-]+$/u'],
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
                function (string $atributo, mixed $categoria, Closure $fallar) use ($valores) {
                    $clase = $valores['licencia_clase'] ?? null;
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
            // Solo funciones activas; al editar se acepta la que la persona ya tenía aunque se haya desactivado
            'funcion_id' => [
                'required',
                $personal && (int) ($valores['funcion_id'] ?? 0) === $personal->funcion_id
                    ? Rule::exists('funciones', 'id')
                    : Rule::exists('funciones', 'id')->where('activo', true)->whereNull('deleted_at'),
            ],
            // Opcional: el formulario ya no lo trae (se cambia con el botón de estado de la fila)
            'activo' => 'sometimes|boolean',
            'password' => [Rule::requiredIf($requiereCuenta && $personal?->password === null), 'nullable', 'string', 'min:6'],
            'imagen' => [Rule::requiredIf($personal === null), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @param  array<string, mixed>  $contexto
     * @return array<string, mixed>
     */
    protected function reglasPorCampo(?int $id = null, array $contexto = []): array
    {
        return $this->reglas($contexto, $id ? Personal::find($id) : null);
    }

    /**
     * La contraseña no se recorta (como en el guardado) y la licencia va en mayúsculas.
     */
    protected function normalizarCampo(string $campo, mixed $valor): mixed
    {
        return match (true) {
            $campo === 'password' => $valor,
            $campo === 'licencia' && is_string($valor) => strtoupper(trim($valor)),
            is_string($valor) => trim($valor),
            default => $valor,
        };
    }

    /**
     * @return array<string, string>
     */
    protected function mensajesDeValidacion(): array
    {
        return [
            'nombres.required' => 'Escribe los nombres.',
            'nombres.regex' => 'Los nombres solo pueden tener letras.',
            'apellido_paterno.required' => 'Escribe el apellido paterno.',
            'apellido_paterno.regex' => 'El apellido paterno solo puede tener letras.',
            'apellido_materno.required' => 'Escribe el apellido materno.',
            'apellido_materno.regex' => 'El apellido materno solo puede tener letras.',
            'dni.required' => 'Escribe el DNI.',
            'dni.digits' => 'El DNI debe tener 8 dígitos.',
            'dni.unique' => 'Ya hay una persona registrada con este DNI.',
            'email.required' => 'Escribe el correo.',
            'email.email' => 'Escribe un correo válido (ej. nombre@correo.com).',
            'email.unique' => 'Ya hay una persona registrada con este correo.',
            'telefono.digits' => 'El teléfono debe tener 9 dígitos.',
            'direccion.required' => 'Escribe la dirección.',
            'direccion.min' => 'La dirección debe tener al menos 10 caracteres.',
            'fecha_nacimiento.required' => 'Indica la fecha de nacimiento.',
            'fecha_nacimiento.before_or_equal' => 'La persona debe ser mayor de 18 años.',
            'funcion_id.required' => 'Elige la función.',
            'funcion_id.exists' => 'Elige una función válida y activa.',
            'password.required' => 'Escribe una contraseña.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'licencia.required' => 'Los conductores necesitan número de licencia.',
            'licencia.regex' => 'Formato: una letra y 8 dígitos (ej. Q12345678).',
            'licencia.unique' => 'Ya hay una persona registrada con este número de licencia.',
            'licencia_clase.required' => 'Elige la clase de la licencia.',
            'licencia_clase.in' => 'Elige una clase válida.',
            'licencia_categoria.required' => 'Elige la categoría de la licencia.',
            'licencia_categoria.in' => 'Elige una categoría válida.',
        ];
    }
}
