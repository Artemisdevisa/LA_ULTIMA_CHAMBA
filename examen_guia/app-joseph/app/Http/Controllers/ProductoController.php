<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Categoria;
use App\Models\Familia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class ProductoController extends Controller
{
    private function done(Request $request, string $msg)
    {
        return $request->expectsJson()
            ? response()->json(['message' => $msg])
            : redirect()->route('productos.index')->with('exito', $msg);
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            return DataTables::of(Producto::with('categoria.familia', 'fotos')->get())
                ->addIndexColumn()
                ->addColumn('foto', fn($p) => ($foto = $p->fotos->firstWhere('perfil', true))
                    ? '<img src="'.asset('storage/'.$foto->url_foto).'" width="40" height="40" class="rounded border">'
                    : '<span class="text-muted">Sin foto</span>')
                ->addColumn('familia', fn($p) => $p->categoria->familia->nombre ?? '-')
                ->addColumn('categoria', fn($p) => $p->categoria->nombre ?? '-')
                ->addColumn('estado', fn($p) => $p->estado
                    ? '<span class="badge bg-success">Activo</span>'
                    : '<span class="badge bg-danger">Inactivo</span>')
                ->addColumn('editar', fn($p) => '
                    <button type="button" class="btn btn-sm btn-outline-warning btnEditar"
                            data-id="'.$p->id.'">
                        <i class="bi bi-pencil"></i>
                    </button>')
                ->addColumn('fotos', fn($p) => '
                    <button type="button" class="btn btn-sm btn-outline-info btnFotos"
                            data-id="'.$p->id.'">
                        <i class="bi bi-images"></i>
                    </button>')
                ->addColumn('eliminar', fn($p) => '
                    <form action="/productos/'.$p->id.'" method="POST" class="frmEliminar">
                        <input type="hidden" name="_token" value="'.csrf_token().'">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>')
                ->rawColumns(['foto', 'estado', 'editar', 'fotos', 'eliminar'])
                ->make(true);
        }

        $categorias = Categoria::with('familia')->get();
        $familias = Familia::all();
        $productos = Producto::with('fotos')->get();

        return view('productos.index', compact('categorias', 'familias', 'productos'));
    }

    public function show(Producto $producto)
    {
        return response()->json($producto->only(['id', 'nombre', 'codigo', 'precio', 'stock', 'descripcion', 'categoria_id', 'estado']));
    }

    public function store(Request $request)
    {
        $datos = $this->datosValidados($request);

        if (empty($datos['codigo'])) {
            $datos['codigo'] = 'PROD-' . uniqid();
        }

        $datos['estado'] = $request->input('estado', 0);

        Producto::create($datos);
        return $this->done($request, 'Producto registrado correctamente.');
    }

    public function update(Request $request, Producto $producto)
    {
        $datos = $this->datosValidados($request, $producto);
        $datos['estado'] = $request->input('estado', 0);

        $producto->update($datos);
        return $this->done($request, 'Producto actualizado correctamente.');
    }

    public function destroy(Request $request, Producto $producto)
    {
        if ($producto->detallesVenta()->exists()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'No se puede eliminar: tiene ventas registradas.'], 422)
                : redirect()->route('productos.index')->with('error', 'No se puede eliminar: tiene ventas registradas.');
        }

        $producto->delete();
        return $this->done($request, 'Producto eliminado correctamente.');
    }

    private function datosValidados(Request $request, ?Producto $producto = null): array
    {
        $nombreUnico = 'unique:producto,nombre'.($producto ? ','.$producto->id : '');
        $codigoUnico = 'unique:producto,codigo'.($producto ? ','.$producto->id : '');

        return $request->validate([
            'nombre'       => ['required', 'string', 'max:100', $nombreUnico],
            'codigo'       => ['nullable', 'string', 'max:100', $codigoUnico],
            'precio'       => ['required', 'numeric', 'min:0'],
            'stock'        => ['required', 'numeric', 'min:0'],
            'descripcion'  => ['nullable', 'string'],
            'categoria_id' => ['required', 'exists:categorias,id'],
        ], [
            'nombre.unique'         => 'Este nombre ya existe.',
            'nombre.required'       => 'El nombre es obligatorio.',
            'precio.required'       => 'El precio es obligatorio.',
            'stock.required'        => 'El stock es obligatorio.',
            'categoria_id.required' => 'Selecciona una categoría.',
        ]);
    }
}