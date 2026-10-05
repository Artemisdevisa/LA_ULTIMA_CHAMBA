<?php

namespace App\Http\Controllers;

use App\Models\Resena;
use App\Models\Zona;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResenaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $resenas = Resena::with(['usuario', 'zona', 'recorrido'])
            ->when($request->integer('zona_id'), fn ($query, int $id) => $query->where('zona_id', $id))
            ->when($request->integer('calificacion'), fn ($query, int $valor) => $query->where('calificacion', $valor))
            ->orderByDesc('creado_en')
            ->paginate(20)
            ->withQueryString();

        return view('panel.resenas.Index', [
            'resenas' => $resenas,
            'zonas' => Zona::orderBy('nombre')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        Resena::create($request->validate($this->reglas()));

        return redirect()->route('panel.resenas.index')->with('exito', 'Reseña registrada correctamente.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Resena $resena): RedirectResponse
    {
        $resena->update($request->validate($this->reglas()));

        return redirect()->route('panel.resenas.index')->with('exito', 'Reseña actualizada correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Resena $resena): RedirectResponse
    {
        $resena->delete();

        return redirect()->route('panel.resenas.index')->with('exito', 'Reseña eliminada correctamente.');
    }

    /**
     * Reglas de validación para crear y actualizar reseñas.
     *
     * @return array<string, array<int, mixed>>
     */
    private function reglas(): array
    {
        return [
            'usuario_id' => ['required', 'exists:users,id'],
            'zona_id' => ['nullable', 'exists:zonas,id'],
            'recorrido_id' => ['nullable', 'exists:recorridos,id'],
            'calificacion' => ['required', 'integer', 'between:1,5'],
            'comentario' => ['nullable', 'string', 'max:500'],
        ];
    }
}
