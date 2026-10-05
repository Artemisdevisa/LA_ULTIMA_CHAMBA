<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(): View
    {
        return view('panel.usuariosRoles.usuarios.Index', [
            'ciudadanos' => User::orderBy('name')->get(),
        ]);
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
}
