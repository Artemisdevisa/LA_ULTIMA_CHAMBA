<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\Distrito;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    use RespondeTabla;

    /**
     * Cuentas de ciudadanos (tabla users). El personal se administra aparte, desde Personal.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['data' => User::with('distrito')->orderBy('name')->get()->map(fn (User $usuario): array => [
                'id' => $usuario->id,
                'nombre' => $usuario->name,
                'name' => $usuario->name,
                'email' => $usuario->email,
                'distrito_id' => $usuario->distrito_id,
                'distrito_nombre' => $usuario->distrito?->nombre ?? '—',
                'telefono' => $usuario->telefono,
                'direccion' => $usuario->direccion,
                'estado' => $usuario->activo,
                ...$this->fechasTabla($usuario),
                'actualizar_url' => route('panel.usuarios-roles.usuarios.update', $usuario),
                'eliminar_url' => route('panel.usuarios-roles.usuarios.destroy', $usuario),
                'estado_url' => route('panel.usuarios-roles.usuarios.estado', $usuario),
            ])]);
        }

        $distritos = Distrito::deChiclayo()->orderBy('nombre')->get(['id', 'nombre']);

        return view('panel.usuariosRoles.usuarios.Index', [
            'distritos' => $distritos,
            'distritoJloId' => $distritos->firstWhere('nombre', 'Jose Leonardo Ortiz')?->id,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $request->validate($this->reglas($request));
        $datos['activo'] = $request->boolean('activo', true);

        User::create($datos);

        return $this->responderPanel($request, 'Cuenta de ciudadano registrada correctamente.', 'panel.usuarios-roles.usuarios.index', 201);
    }

    public function update(Request $request, User $usuario): RedirectResponse|JsonResponse
    {
        $datos = $request->validate($this->reglas($request, $usuario));
        $datos['activo'] = $request->boolean('activo', $usuario->activo);

        if (($datos['password'] ?? null) === null) {
            unset($datos['password']);
        }

        $usuario->update($datos);

        return $this->responderPanel($request, 'Cuenta actualizada correctamente.', 'panel.usuarios-roles.usuarios.index');
    }

    public function destroy(Request $request, User $usuario): RedirectResponse|JsonResponse
    {
        $usuario->delete();

        return $this->responderPanel($request, 'Cuenta eliminada correctamente.', 'panel.usuarios-roles.usuarios.index');
    }

    public function alternarEstado(Request $request, User $usuario): RedirectResponse|JsonResponse
    {
        $usuario->update(['activo' => ! $usuario->activo]);

        return $this->responderPanel($request, $usuario->activo ? 'Cuenta activada correctamente.' : 'Cuenta desactivada correctamente.');
    }

    /**
     * @return array<string, mixed>
     */
    private function reglas(Request $request, ?User $usuario = null): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($usuario?->id)],
            'password' => [Rule::requiredIf($usuario === null), 'nullable', 'string', 'min:6'],
            'distrito_id' => ['required', Rule::exists('distritos', 'id')],
            'telefono' => ['nullable', 'digits:9'],
            'direccion' => ['nullable', 'string', 'max:255'],
        ];
    }
}
