<?php

namespace App\Http\Controllers;

use App\Models\Venta;
use App\Models\Producto;
use App\Models\DetalleVenta;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Yajra\DataTables\Facades\DataTables;

class VentaController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            return DataTables::of(Venta::with('detalles')->get())
                ->addIndexColumn()
                ->addColumn('estado', fn($v) => $v->estado == 1
                    ? '<span class="badge bg-success">Registrada</span>'
                    : '<span class="badge bg-danger">Anulada</span>')
                ->addColumn('acciones', fn($v) => '
                    <a href="/ventas/'.$v->id.'" class="btn btn-sm btn-outline-info">
                        <i class="bi bi-eye"></i>
                    </a>
                    '.($v->estado == 1 ? '
                    <form action="/ventas/'.$v->id.'/anular" method="POST" class="d-inline frmAnular">
                        <input type="hidden" name="_token" value="'.csrf_token().'">
                        <input type="hidden" name="_method" value="PATCH">
                        <button type="submit" class="btn btn-sm btn-outline-warning">
                            <i class="bi bi-x-circle"></i>
                        </button>
                    </form>' : '').'
                    <form action="/ventas/'.$v->id.'" method="POST" class="d-inline frmEliminar">
                        <input type="hidden" name="_token" value="'.csrf_token().'">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                ')
                ->rawColumns(['estado', 'acciones'])
                ->make(true);
        }

        return view('ventas.index');
    }

    public function create(): View
    {
        $productos = Producto::where('stock', '>', 0)->get();
        return view('ventas.create', compact('productos'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'productos'               => ['required', 'array', 'min:1'],
            'productos.*.producto_id' => ['required', 'exists:producto,id'],
            'productos.*.cantidad'    => ['required', 'numeric', 'min:0.1'],
        ]);

        foreach ($request->productos as $item) {
            $producto = Producto::find($item['producto_id']);
            if ($item['cantidad'] > $producto->stock) {
                return redirect()->route('ventas.create')
                    ->with('error', "Stock insuficiente para {$producto->nombre}. Stock disponible: {$producto->stock}");
            }
        }

        $total = 0;
        $detalles = [];

        foreach ($request->productos as $item) {
            $producto = Producto::find($item['producto_id']);
            $subtotal = $producto->precio * $item['cantidad'];
            $total += $subtotal;

            $detalles[] = [
                'producto_id'     => $producto->id,
                'cantidad'        => $item['cantidad'],
                'precio_unitario' => $producto->precio,
                'subtotal'        => $subtotal,
            ];
        }

        $venta = Venta::create([
            'numero' => (Venta::max('numero') ?? 0) + 1,
            'fecha'  => now(),
            'total'  => $total,
            'estado' => 1,
        ]);

        foreach ($detalles as $detalle) {
            $venta->detalles()->create($detalle);
            Producto::find($detalle['producto_id'])->decrement('stock', $detalle['cantidad']);
        }

        return redirect()->route('ventas.index')
            ->with('exito', 'Venta registrada correctamente.');
    }

    public function show(Venta $venta): View
    {
        $venta->load('detalles.producto');
        $productos = Producto::where('stock', '>', 0)->get();
        return view('ventas.show', compact('venta', 'productos'));
    }

    public function anular(Venta $venta): RedirectResponse
    {
        foreach ($venta->detalles as $detalle) {
            $detalle->producto->increment('stock', $detalle->cantidad);
        }
        $venta->update(['estado' => 0]);
        return redirect()->route('ventas.index')
            ->with('exito', 'Venta anulada correctamente.');
    }

    public function destroy(Venta $venta): RedirectResponse
    {
        foreach ($venta->detalles as $detalle) {
            $detalle->producto->increment('stock', $detalle->cantidad);
        }
        $venta->detalles()->delete();
        $venta->delete();
        return redirect()->route('ventas.index')
            ->with('exito', 'Venta eliminada correctamente.');
    }

    public function agregarDetalle(Request $request, Venta $venta): RedirectResponse
    {
        $request->validate([
            'producto_id' => ['required', 'exists:producto,id'],
            'cantidad'    => ['required', 'numeric', 'min:1'],
        ]);

        $producto = Producto::find($request->producto_id);

        if ($request->cantidad > $producto->stock) {
            return redirect()->route('ventas.show', $venta)
                ->with('error', "Stock insuficiente para {$producto->nombre}. Stock disponible: {$producto->stock}");
        }

        $subtotal = $producto->precio * $request->cantidad;

        $venta->detalles()->create([
            'producto_id'     => $producto->id,
            'cantidad'        => $request->cantidad,
            'precio_unitario' => $producto->precio,
            'subtotal'        => $subtotal,
        ]);

        $producto->decrement('stock', $request->cantidad);
        $venta->update(['total' => $venta->detalles()->sum('subtotal')]);

        return redirect()->route('ventas.show', $venta)
            ->with('exito', 'Producto agregado correctamente.');
    }

    public function quitarDetalle(DetalleVenta $detalle): RedirectResponse
    {
        $venta = $detalle->venta;
        $detalle->producto->increment('stock', $detalle->cantidad);
        $detalle->delete();
        $venta->update(['total' => $venta->detalles()->sum('subtotal')]);

        return redirect()->route('ventas.show', $venta)
            ->with('exito', 'Producto quitado correctamente.');
    }
}