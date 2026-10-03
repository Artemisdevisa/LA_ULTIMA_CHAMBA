<?php

namespace App\Http\Controllers;

use App\Models\ImagenVehiculo;
use App\Models\Vehiculo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ImagenVehiculoController extends Controller
{
    /**
     * Galería de imágenes del vehículo.
     */
    public function index(Vehiculo $vehiculo): View
    {
        return view('panel.vehiculos.vehiculos.Imagenes', [
            'vehiculo' => $vehiculo->load('modelo.marca'),
            'imagenes' => $vehiculo->imagenes()->orderByDesc('es_perfil')->oldest()->get(),
        ]);
    }

    /**
     * Agrega una o varias imágenes al vehículo.
     */
    public function store(Request $request, Vehiculo $vehiculo): RedirectResponse
    {
        $request->validate([
            'imagenes' => ['required', 'array', 'max:10'],
            'imagenes.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $vehiculo->agregarImagenes($request->file('imagenes'));

        return redirect()
            ->route('panel.vehiculos.listado.imagenes', $vehiculo)
            ->with('exito', 'Imágenes agregadas correctamente.');
    }

    /**
     * Marca la imagen como principal y desmarca las demás del mismo vehículo.
     */
    public function principal(ImagenVehiculo $imagen): RedirectResponse
    {
        $imagen->vehiculo->imagenes()->update(['es_perfil' => false]);
        $imagen->update(['es_perfil' => true]);

        return redirect()
            ->route('panel.vehiculos.listado.imagenes', $imagen->vehiculo_id)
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

        return redirect()
            ->route('panel.vehiculos.listado.imagenes', $imagen->vehiculo_id)
            ->with('exito', 'Imagen eliminada correctamente.');
    }
}
