<?php

namespace App\Http\Controllers;

use App\Models\ImagenVehiculo;
use App\Models\Vehiculo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ImagenVehiculoController extends Controller
{
    /**
     * Sube una o varias imágenes al vehículo; si aún no tiene principal, la primera lo será.
     * Los errores van en el grupo "imagenes" para no abrir el modal de editar vehículo.
     */
    public function store(Request $request, Vehiculo $vehiculo): RedirectResponse
    {
        $request->validateWithBag('imagenes', [
            'imagenes' => ['required', 'array', 'max:10'],
            'imagenes.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        foreach ($request->file('imagenes') as $archivo) {
            $vehiculo->imagenes()->create([
                'imagen' => $archivo->store('vehiculos', 'public'),
                'es_perfil' => ! $vehiculo->imagenes()->where('es_perfil', true)->exists(),
            ]);
        }

        return back()
            ->with('abrir_imagenes', $vehiculo->id)
            ->with('exito', 'Imágenes subidas correctamente.');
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
}
