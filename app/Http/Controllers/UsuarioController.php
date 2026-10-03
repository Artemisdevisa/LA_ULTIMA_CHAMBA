<?php

namespace App\Http\Controllers;

use App\Models\Personal;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(): View
    {
        return view('panel.usuariosRoles.usuarios.Index', [
            'personal' => User::with(['personal.funcion', 'roles'])
                ->whereNotNull('personal_id')
                ->orderBy('name')
                ->get(),
            'ciudadanos' => User::whereNull('personal_id')
                ->orderBy('name')
                ->get(),
            'roles' => Rol::orderBy('nombre')->get(),
            'personalSinCuenta' => Personal::whereDoesntHave('usuario')->conAccesoAlPanel()->ordenado()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate($this->reglasCuenta());

        User::create([
            'name' => $datos['name'],
            'email' => $datos['email'],
            'password' => Hash::make($datos['password']),
            'personal_id' => $datos['personal_id'],
        ]);

        return redirect()->route('panel.usuarios-roles.usuarios.index')->with('exito', 'Cuenta creada correctamente.');
    }

    public function actualizarDatos(Request $request, User $usuario): RedirectResponse
    {
        $request->merge(['password' => $request->filled('password') ? $request->input('password') : null]);

        $datos = $request->validate($this->reglasCuenta($usuario));

        $usuario->update([
            'name' => $datos['name'],
            'email' => $datos['email'],
            ...($datos['password'] !== null ? ['password' => Hash::make($datos['password'])] : []),
        ]);

        return redirect()->route('panel.usuarios-roles.usuarios.index')->with('exito', 'Cuenta actualizada correctamente.');
    }

    public function actualizarRoles(Request $request, User $usuario): RedirectResponse
    {
        $datos = $request->validate([
            'roles' => 'nullable|array',
            'roles.*' => 'integer|exists:roles,id',
        ]);

        $usuario->roles()->sync($datos['roles'] ?? []);

        return redirect()->route('panel.usuarios-roles.usuarios.index')->with('exito', 'Roles actualizados correctamente.');
    }

    public function alternarEstado(Request $request, User $usuario): RedirectResponse|JsonResponse
    {
        $usuario->update(['activo' => ! $usuario->activo]);

        if ($request->wantsJson()) {
            return response()->json(['activo' => $usuario->activo]);
        }

        return redirect()->route('panel.usuarios-roles.usuarios.index')
            ->with('exito', $usuario->activo ? 'Cuenta activada correctamente.' : 'Cuenta desactivada correctamente.');
    }

    private function reglasCuenta(?User $usuario = null): array
    {
        return [
            'name' => 'required|string|max:150',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($usuario?->id)],
            'password' => [$usuario ? 'nullable' : 'required', 'string', 'min:8'],
            'personal_id' => [
                Rule::requiredIf($usuario === null),
                'nullable',
                'exists:personal,id',
                Rule::unique('users', 'personal_id')->ignore($usuario?->id),
            ],
        ];
    }
}
