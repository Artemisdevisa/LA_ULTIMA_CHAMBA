<?php

namespace App\Http\Controllers;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A diferencia de un CRUD normal, aquí no se crean ni editan "usuario_roles" directamente:
 * esa tabla es solo el puente de la relación muchos-a-muchos entre User y Rol. Lo único
 * que se gestiona es "qué roles tiene este usuario", con sync() sobre la relación.
 */
class UsuarioRolController extends Controller
{
    /**
     * Listado de usuarios con los roles que tiene asignados cada uno.
     */
    public function index(): View
    {
        return view('panel.usuariosRoles.usuarios.Index', [
            'usuarios' => User::with('roles')->orderBy('name')->get(),
            'roles' => Rol::orderBy('nombre')->get(),
        ]);
    }

    /**
     * Reemplaza los roles del usuario por los que llegaron marcados en el formulario.
     */
    public function update(Request $request, User $usuario): RedirectResponse
    {
        $datos = $request->validate([
            'roles' => 'nullable|array',
            'roles.*' => 'integer|exists:roles,id',
        ]);

        // sync() deja al usuario con EXACTAMENTE estos roles: agrega las filas nuevas en
        // usuario_roles, borra las que ya no vienen marcadas y no toca las que siguen igual.
        $usuario->roles()->sync($datos['roles'] ?? []);

        return redirect()->route('panel.usuarios-roles.usuarios.index')->with('exito', 'Roles actualizados correctamente.');
    }
}
