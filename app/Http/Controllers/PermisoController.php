<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\Funcion;
use App\Models\Permiso;
use App\Models\Personal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PermisoController extends Controller
{
    use RespondeTabla;

    public function index(): View
    {
        return view('panel.usuariosRoles.personal.Index');
    }

    public function funcionesPagina(): View
    {
        return view('panel.usuariosRoles.funciones.Index');
    }

    /**
     * El personal cuya función necesita cuenta de acceso (panel web o app móvil). El "rol" de
     * cada persona es su Función, que ya se elige al crearla o editarla desde el módulo Personal.
     */
    public function cuentas(): JsonResponse
    {
        return response()->json(['data' => Personal::with('funcion')
            ->whereHas('funcion', fn ($consulta) => $consulta->where('requiere_cuenta', true))
            ->ordenado()->get()
            ->map(fn (Personal $persona): array => [
                'id' => $persona->id,
                'nombre' => $persona->nombre_completo,
                'dni' => $persona->dni,
                'email' => $persona->email,
                'funcion_nombre' => $persona->funcion->nombre,
                'estado' => $persona->activo,
                'permisos_url' => route('panel.usuarios-roles.personal.permisos.edit', $persona->funcion),
            ])]);
    }

    /**
     * Las funciones del personal, con cuántos permisos tiene cada una. Desde aquí se entra
     * a configurar qué puede ver, crear, editar o eliminar cada función en el panel.
     */
    public function funciones(): JsonResponse
    {
        return response()->json(['data' => Funcion::withCount(['personal', 'permisos'])->orderBy('nombre')->get()
            ->map(fn (Funcion $funcion): array => [
                'id' => $funcion->id,
                'nombre' => $funcion->nombre,
                'personal_count' => $funcion->personal_count,
                'permisos_count' => $funcion->permisos_count,
                'total_permisos' => count(Permiso::MODULOS) * count(Permiso::ACCIONES),
                'entra_al_panel' => $funcion->requiere_cuenta && ! $funcion->acceso_app,
                ...$this->fechasTabla($funcion),
                'permisos_url' => route('panel.usuarios-roles.personal.permisos.edit', $funcion),
            ])]);
    }

    public function edit(Funcion $funcion): View
    {
        $funcion->load('permisos');
        $concedidos = $funcion->permisos->map(fn (Permiso $permiso) => "{$permiso->modulo}.{$permiso->accion}")->all();

        return view('panel.usuariosRoles.personal.Permisos', [
            'funcion' => $funcion,
            'modulos' => Permiso::MODULOS,
            'acciones' => Permiso::ACCIONES,
            'concedidos' => $concedidos,
        ]);
    }

    public function update(Request $request, Funcion $funcion): RedirectResponse
    {
        $datos = $request->validate(['permisos' => ['array'], 'permisos.*' => ['string']]);

        $ids = Permiso::query()
            ->where(function ($consulta) use ($datos) {
                foreach ($datos['permisos'] ?? [] as $clave) {
                    [$modulo, $accion] = array_pad(explode('.', (string) $clave, 2), 2, null);
                    $consulta->orWhere(fn ($q) => $q->where('modulo', $modulo)->where('accion', $accion));
                }
            })
            ->pluck('id');

        $funcion->permisos()->sync($ids);

        return redirect()->route('panel.usuarios-roles.funciones.index')
            ->with('exito', "Permisos de \"{$funcion->nombre}\" actualizados correctamente.");
    }
}
