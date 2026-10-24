<?php

namespace App\Http\Controllers;

use App\Models\ImagenVehiculo;
use App\Models\Vehiculo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ImagenVehiculoController extends Controller
{
    public function index(Vehiculo $vehiculo): JsonResponse
    {
        return response()->json([
            'imagenes' => $vehiculo->imagenes()->orderByDesc('es_perfil')->orderBy('id')->get()
                ->map(fn (ImagenVehiculo $imagen): array => $this->paraJson($imagen)),
        ]);
    }

    /**
     * Sube una o varias imágenes al vehículo; si aún no tiene principal, la primera lo será.
     * Los errores van en el grupo "imagenes" para no abrir el modal de editar vehículo.
     */
    public function store(Request $request, Vehiculo $vehiculo): RedirectResponse|JsonResponse
    {
        $request->validateWithBag('imagenes', [
            'imagenes' => ['required', 'array', 'max:10'],
            'imagenes.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $creadas = [];
        foreach ($request->file('imagenes') as $archivo) {
            $creadas[] = $vehiculo->imagenes()->create([
                'imagen' => $archivo->store('vehiculos', 'public'),
                'es_perfil' => ! $vehiculo->imagenes()->where('es_perfil', true)->exists(),
            ]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'imagenes' => collect($creadas)->map(fn (ImagenVehiculo $imagen) => $this->paraJson($imagen)),
            ], 201);
        }

        return back()
            ->with('abrir_imagenes', $vehiculo->id)
            ->with('exito', 'Imágenes subidas correctamente.');
    }

    /**
     * Marca la imagen como principal y desmarca las demás del mismo vehículo.
     */
    public function principal(Request $request, ImagenVehiculo $imagen): RedirectResponse|JsonResponse
    {
        $imagen->vehiculo->imagenes()->update(['es_perfil' => false]);
        $imagen->update(['es_perfil' => true]);

        if ($request->wantsJson()) {
            return response()->json([
                'imagenes' => $imagen->vehiculo->imagenes()->get()->map(fn (ImagenVehiculo $img) => $this->paraJson($img)),
            ]);
        }

        return back()
            ->with('abrir_imagenes', $imagen->vehiculo_id)
            ->with('exito', 'Imagen principal actualizada.');
    }

    /**
     * Elimina una imagen. Si era la principal y quedan otras, la primera que quede pasa a serlo.
     */
    public function destroy(Request $request, ImagenVehiculo $imagen): RedirectResponse|JsonResponse
    {
        $vehiculo = $imagen->vehiculo;
        $eraPrincipal = $imagen->es_perfil;

        Storage::disk('public')->delete($imagen->imagen);
        $imagen->delete();

        if ($eraPrincipal) {
            $vehiculo->imagenes()->orderBy('id')->first()?->update(['es_perfil' => true]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'imagenes' => $vehiculo->imagenes()->get()->map(fn (ImagenVehiculo $img) => $this->paraJson($img)),
            ]);
        }

        return back()
            ->with('abrir_imagenes', $vehiculo->id)
            ->with('exito', 'Imagen eliminada correctamente.');
    }

    /**
     * @return array<string, mixed>
     */
    private function paraJson(ImagenVehiculo $imagen): array
    {
        return [
            'id' => $imagen->id,
            'url' => Storage::disk('public')->url($imagen->imagen),
            'es_perfil' => $imagen->es_perfil,
            'principal_url' => route('panel.vehiculos.imagenes.principal', $imagen),
            'eliminar_url' => route('panel.vehiculos.imagenes.destroy', $imagen),
        ];
    }
}
