<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PhotoController extends Controller
{
    public function store(Request $request, Producto $producto)
    {
        $request->validate([
            'imagenes'   => ['required', 'array'],
            'imagenes.*' => ['image', 'max:2048'],
        ]);

        $tienePerfil = $producto->fotos()->where('perfil', true)->exists();

        foreach ($request->file('imagenes') as $i => $archivo) {
            $ruta = $archivo->store('fotos', 'public');
            $producto->fotos()->create([
                'url_foto' => $ruta,
                'perfil'   => !$tienePerfil && $i === 0,
            ]);
            if ($i === 0) $tienePerfil = true;
        }

        return redirect()->route('productos.index')
            ->with('exito', 'Fotos subidas correctamente.');
    }

    public function perfil(Photo $photo)
    {
        $photo->producto->fotos()->update(['perfil' => false]);
        $photo->update(['perfil' => true]);

        return redirect()->route('productos.index')
            ->with('exito', 'Foto principal actualizada.');
    }

    public function destroy(Photo $photo)
    {
        Storage::disk('public')->delete($photo->url_foto);
        $photo->delete();

        return redirect()->route('productos.index')
            ->with('exito', 'Foto eliminada correctamente.');
    }
}