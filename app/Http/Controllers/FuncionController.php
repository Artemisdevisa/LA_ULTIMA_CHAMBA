<?php

namespace App\Http\Controllers;

use App\Models\Funcion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FuncionController extends Controller
{
    /**
     * La vista carga las funciones por AJAX y DataTables las pagina en el navegador.
     * En "personal_count" también cuenta el personal eliminado: mientras exista, la función no se puede eliminar.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'data' => Funcion::withCount(['personal' => fn ($consulta) => $consulta->withTrashed()])->orderBy('nombre')->get()->map(fn (Funcion $funcion): array => [
                    'id' => $funcion->id,
                    'nombre' => $funcion->nombre,
                    'descripcion' => $funcion->descripcion,
                    'es_predefinida' => $funcion->es_predefinida,
                    'requiere_cuenta' => $funcion->requiere_cuenta,
                    'acceso_panel' => $funcion->acceso_panel,
                    'acceso_app' => $funcion->acceso_app,
                    'personal_count' => $funcion->personal_count,
                    'estado' => $funcion->activo,
                    'creacion' => [
                        'mostrar' => $funcion->created_at?->format('d/m/Y H:i') ?? '',
                        'ordenar' => $funcion->created_at?->getTimestamp() ?? 0,
                    ],
                    'actualizacion' => [
                        'mostrar' => $funcion->updated_at?->format('d/m/Y H:i') ?? '',
                        'ordenar' => $funcion->updated_at?->getTimestamp() ?? 0,
                    ],
                    'actualizar_url' => route('panel.personal.funciones.update', $funcion),
                    'eliminar_url' => route('panel.personal.funciones.destroy', $funcion),
                    'estado_url' => route('panel.personal.funciones.estado', $funcion),
                ]),
            ]);
        }

        return view('panel.personal.funciones.Index');
    }

    /**
     * Registra una función nueva. Si hay una eliminada con el mismo nombre se recupera (sin sus permisos
     * antiguos), porque el nombre es único en la base de datos aunque la función esté eliminada.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $this->datosValidados($request);
        $eliminada = Funcion::onlyTrashed()->where('nombre', $datos['nombre'])->first();

        if ($eliminada) {
            $eliminada->restore();
            $eliminada->permisos()->detach();
            $eliminada->update([...$datos, 'activo' => true]);
        } else {
            Funcion::create($datos);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Función registrada correctamente.'], 201);
        }

        return redirect()
            ->route('panel.personal.funciones.index')
            ->with('exito', 'Función registrada correctamente.');
    }

    /**
     * Actualiza la función. En las predefinidas (Conductor, Ayudante y Administrador) solo se cambia la
     * descripción: el sistema depende de su nombre y de sus accesos.
     */
    public function update(Request $request, Funcion $funcion): RedirectResponse|JsonResponse
    {
        $datos = $this->datosValidados($request, $funcion);

        if ($funcion->es_predefinida) {
            if ($datos['nombre'] !== $funcion->nombre) {
                throw ValidationException::withMessages(['nombre' => 'No se puede cambiar el nombre de una función predefinida.']);
            }

            $datos = ['descripcion' => $datos['descripcion']];
        }

        $funcion->update($datos);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Función actualizada correctamente.']);
        }

        return redirect()
            ->route('panel.personal.funciones.index')
            ->with('exito', 'Función actualizada correctamente.');
    }

    /**
     * Elimina la función, solo si no es predefinida y nadie la tiene (tampoco personal eliminado).
     */
    public function destroy(Request $request, Funcion $funcion): RedirectResponse|JsonResponse
    {
        $error = null;

        if ($funcion->es_predefinida) {
            $error = 'No se puede eliminar una función predefinida.';
        } elseif ($funcion->personal()->withTrashed()->exists()) {
            $error = 'No se puede eliminar: hay personal con esta función (también cuenta el personal eliminado). Puedes desactivarla.';
        }

        if ($error) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $error], 422);
            }

            return redirect()
                ->route('panel.personal.funciones.index')
                ->with('error', $error);
        }

        $funcion->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Función eliminada correctamente.']);
        }

        return redirect()
            ->route('panel.personal.funciones.index')
            ->with('exito', 'Función eliminada correctamente.');
    }

    /**
     * Activa o desactiva la función. Inactiva: no se puede asignar a personal nuevo y quien la tiene no
     * puede iniciar sesión. Las predefinidas no se pueden desactivar.
     */
    public function cambiarEstado(Request $request, Funcion $funcion): RedirectResponse|JsonResponse
    {
        if ($funcion->es_predefinida && $funcion->activo) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'No se puede desactivar una función predefinida.'], 422);
            }

            return redirect()
                ->route('panel.personal.funciones.index')
                ->with('error', 'No se puede desactivar una función predefinida.');
        }

        $funcion->update(['activo' => ! $funcion->activo]);
        $mensaje = $funcion->activo ? 'Función activada correctamente.' : 'Función desactivada correctamente.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $mensaje]);
        }

        return redirect()
            ->route('panel.personal.funciones.index')
            ->with('exito', $mensaje);
    }

    /**
     * Reglas compartidas por el registro y la edición. El panel y la app necesitan cuenta de acceso.
     *
     * @return array{nombre: string, descripcion: ?string, requiere_cuenta: bool, acceso_panel: bool, acceso_app: bool}
     */
    private function datosValidados(Request $request, ?Funcion $funcion = null): array
    {
        // Al registrar se ignoran las eliminadas (store las recupera); al editar no, porque chocaría en la base de datos
        $nombreUnico = $funcion
            ? 'unique:funciones,nombre,'.$funcion->id
            : 'unique:funciones,nombre,NULL,id,deleted_at,NULL';

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'min:3', 'max:100', $nombreUnico],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'requiere_cuenta' => ['nullable', 'boolean'],
            'acceso_panel' => ['nullable', 'boolean'],
            'acceso_app' => ['nullable', 'boolean'],
        ], [
            'nombre.min' => 'El nombre debe tener al menos 3 caracteres.',
            'nombre.unique' => 'Ya existe una función con ese nombre (puede estar eliminada).',
        ]);

        $datos['descripcion'] ??= null;
        $datos['requiere_cuenta'] = $request->boolean('requiere_cuenta');
        $datos['acceso_panel'] = $request->boolean('acceso_panel');
        $datos['acceso_app'] = $request->boolean('acceso_app');

        if (! $funcion?->es_predefinida && ! $datos['requiere_cuenta'] && ($datos['acceso_panel'] || $datos['acceso_app'])) {
            throw ValidationException::withMessages(['requiere_cuenta' => 'Para entrar al panel o a la app, la función debe requerir cuenta de acceso.']);
        }

        return $datos;
    }
}
