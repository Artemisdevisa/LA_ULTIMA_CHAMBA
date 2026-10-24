<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Familia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class CategoriaController extends Controller
{
    private function done(Request $request, string $msg)
    {
        return $request->expectsJson()
            ? response()->json(['message' => $msg])
            : redirect()->route('categorias.index')->with('exito', $msg);
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            return DataTables::of(Categoria::with('familia')->get())
                ->addIndexColumn()
                ->addColumn('familia', fn($c) => $c->familia->nombre ?? '-')
                ->addColumn('logo', fn($c) => $c->logo
                    ? '<img src="'.asset('storage/'.$c->logo).'" width="40" height="40" class="rounded border">'
                    : '<span class="text-muted">Sin logo</span>')
                ->addColumn('editar', fn($c) => '
                    <button type="button" class="btn btn-sm btn-outline-warning btnEditar"
                            data-id="'.$c->id.'">
                        <i class="bi bi-pencil"></i>
                    </button>')
                ->addColumn('eliminar', fn($c) => '
                    <form action="/categorias/'.$c->id.'" method="POST" class="frmEliminar">
                        <input type="hidden" name="_token" value="'.csrf_token().'">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>')
                ->rawColumns(['logo', 'editar', 'eliminar'])
                ->make(true);
        }

        $familias = Familia::all();
        return view('categorias.index', compact('familias'));
    }

    public function show(Categoria $categoria)
    {
        return response()->json($categoria->only(['id', 'nombre', 'descripcion', 'familia_id', 'logo']));
    }

    public function store(Request $request)
    {
        $datos = $this->datosValidados($request);

        if ($request->hasFile('logo')) {
            $datos['logo'] = $request->file('logo')->store('categorias', 'public');
        }

        Categoria::create($datos);
        return $this->done($request, 'Categoría registrada correctamente.');
    }

    public function update(Request $request, Categoria $categoria)
    {
        $datos = $this->datosValidados($request, $categoria);

        if ($request->hasFile('logo')) {
            if ($categoria->logo) {
                Storage::disk('public')->delete($categoria->logo);
            }
            $datos['logo'] = $request->file('logo')->store('categorias', 'public');
        }

        $categoria->update($datos);
        return $this->done($request, 'Categoría actualizada correctamente.');
    }

    public function destroy(Request $request, Categoria $categoria)
    {
        if ($categoria->productos()->exists()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'No se puede eliminar: tiene productos asociados.'], 422)
                : redirect()->route('categorias.index')->with('error', 'No se puede eliminar: tiene productos asociados.');
        }

        if ($categoria->logo) {
            Storage::disk('public')->delete($categoria->logo);
        }

        $categoria->delete();
        return $this->done($request, 'Categoría eliminada correctamente.');
    }

    private function datosValidados(Request $request, ?Categoria $categoria = null): array
    {
        $nombreUnico = 'unique:categorias,nombre'.($categoria ? ','.$categoria->id : '');

        return $request->validate([
            'nombre'      => ['required', 'string', 'max:100', $nombreUnico],
            'descripcion' => ['nullable', 'string'],
            'logo'        => ['nullable', 'image', 'max:2048'],
            'familia_id'  => ['required', 'exists:familias,id'],
        ], [
            'nombre.unique'         => 'Este nombre ya existe.',
            'nombre.required'       => 'El nombre es obligatorio.',
            'familia_id.required'   => 'Selecciona una familia.',
        ]);
    }
}