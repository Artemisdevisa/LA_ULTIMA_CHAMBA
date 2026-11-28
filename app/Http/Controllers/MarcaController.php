<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\Marca;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MarcaController extends Controller
{
    use RespondeTabla;

    /**
     * Listado para DataTables con búsqueda y paginación en el navegador.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['data' => Marca::latest()->orderByDesc('id')->get()->map(fn (Marca $marca): array => [
                ...$marca->only(['id', 'nombre', 'descripcion', 'estado']),
                ...$this->fechasTabla($marca),
                'imagen_url' => $marca->imagen ? Storage::disk('public')->url($marca->imagen) : null,
                'actualizar_url' => route('panel.vehiculos.marcas.update', $marca),
                'eliminar_url' => route('panel.vehiculos.marcas.destroy', $marca),
                'estado_url' => route('panel.vehiculos.marcas.estado', $marca),
            ])]);
        }

        return view('panel.vehiculos.marcas.Index');
    }

    /**
     * Registra una marca nueva con su imagen opcional.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $this->datosValidados($request);

        if ($request->hasFile('imagen')) {
            $datos['imagen'] = $request->file('imagen')->store('marcas', 'public');
        }

        Marca::create($datos);

        return $this->responderPanel($request, 'Marca registrada correctamente.', 'panel.vehiculos.marcas', 201);
    }

    /**
     * Actualiza la marca; si llega una imagen nueva reemplaza la anterior.
     */
    public function update(Request $request, Marca $marca): RedirectResponse|JsonResponse
    {
        $datos = $this->datosValidados($request, $marca);

        if ($request->hasFile('imagen')) {
            $this->eliminarImagen($marca);
            $datos['imagen'] = $request->file('imagen')->store('marcas', 'public');
        } else {
            unset($datos['imagen']);
        }

        $marca->update($datos);

        return $this->responderPanel($request, 'Marca actualizada correctamente.', 'panel.vehiculos.marcas');
    }

    /**
     * Invierte el estado de la marca: Activo pasa a Inactivo y viceversa.
     */
    public function cambiarEstado(Request $request, Marca $marca): RedirectResponse|JsonResponse
    {
        $marca->update(['estado' => ! $marca->estado]);

        return $this->responderPanel($request, 'Estado actualizado correctamente.');
    }

    /**
     * Elimina la marca y su imagen, solo si no tiene modelos.
     */
    public function destroy(Request $request, Marca $marca): RedirectResponse|JsonResponse
    {
        if ($marca->modelos()->exists()) {
            return $this->responderPanel($request, 'No se puede eliminar: la marca tiene modelos registrados.', 'panel.vehiculos.marcas', 422);
        }

        $this->eliminarImagen($marca);
        $marca->delete();

        return $this->responderPanel($request, 'Marca eliminada correctamente.', 'panel.vehiculos.marcas');
    }

    private function eliminarImagen(Marca $marca): void
    {
        if ($marca->imagen) {
            Storage::disk('public')->delete($marca->imagen);
        }
    }

    /**
     * Reglas compartidas por el registro y la edición.
     *
     * @return array<string, mixed>
     */
    private function datosValidados(Request $request, ?Marca $marca = null): array
    {
        $nombreUnico = function (string $atributo, mixed $valor, \Closure $falla) use ($marca): void {
            $existe = Marca::whereRaw('LOWER(nombre) = ?', [Str::lower($valor)])
                ->when($marca, fn ($consulta) => $consulta->where('id', '!=', $marca->id))
                ->exists();

            if ($existe) {
                $falla('Ya existe una marca con ese nombre.');
            }
        };

        return $request->validate([
            'nombre' => ['required', 'string', 'max:255', $nombreUnico],
            'descripcion' => ['required', 'string', 'max:255'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}
