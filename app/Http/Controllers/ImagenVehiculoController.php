<?php

namespace App\Http\Controllers;

use App\Models\ImagenVehiculo;
use App\Models\Vehiculo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ImagenVehiculoController extends Controller
{
    /**
     * Agrega una o varias imágenes al vehículo.
     * Los errores van en su propio grupo para no abrir el modal de edición.
     */
    public function store(Request $request, Vehiculo $vehiculo): RedirectResponse
    {
        $request->validateWithBag('imagenes', [
            'imagenes' => ['required', 'array', 'max:10'],
            'imagenes.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $vehiculo->agregarImagenes($request->file('imagenes'));

        return back()
            ->with('abrir_imagenes', $vehiculo->id)
            ->with('exito', 'Imágenes agregadas correctamente.');
    }

    /**
     * Marca la imagen como principal y desmarca las demás del mismo vehículo.
     */
    public function principal(ImagenVehiculo $imagen): RedirectResponse
    {
        $imagen->vehiculo->imagenes()->update(['es_perfil' => false]);
        $imagen->update(['es_perfil' => true]);

        return back()
            ->with('abrir_imagenes', $imagen->vehiculo_id)
            ->with('exito', 'Imagen principal actualizada.');
    }

    /**
     * Elimina la imagen; si era la principal, la siguiente pasa a serlo.
     */
    public function destroy(ImagenVehiculo $imagen): RedirectResponse
    {
        Storage::disk('public')->delete($imagen->imagen);
        $imagen->delete();

        if ($imagen->es_perfil) {
            $imagen->vehiculo->imagenes()->oldest()->first()?->update(['es_perfil' => true]);
        }

        return back()
            ->with('abrir_imagenes', $imagen->vehiculo_id)
            ->with('exito', 'Imagen eliminada correctamente.');
    }
}
