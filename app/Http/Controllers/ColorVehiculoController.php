<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\Vehiculo;
use App\Models\ColorVehiculo;

class ColorVehiculoController extends Controller
{
    public function index(Request $request): View
    {
        // Filtros de la URL, ej: ?buscar=ABC&tipo=2&filas=10
        $buscar = trim((string) $request->input('buscar'));
        $tipo = $request->integer('tipo');
        $filas = $request->integer('filas');
        $filas = $filas > 0 ? min($filas, 10) : 10;

        // select * from vehicle
        $consulta = ColorVehiculo::query();

        // ... where (placa like '%ABC%' or el nombre del modelo like '%ABC%')
        if ($buscar !== '') {
            $consulta->where(fn ($filtro) => $filtro
                ->where('placa', 'like', "%{$buscar}%"));
        }

        // ... and tipo_vehiculo_id = 2
        if ($tipo) {
            $consulta->where('tipo_vehiculo_id', $tipo);
        }

        // ... order by created_at desc limit 10  (aquí se ejecuta)
        $colores = $consulta->latest()->paginate($filas)->withQueryString();

        // Datos para la tabla y para los <select> del modal
        return view('panel.vehiculos.colores.Index', [
            'colores' => $colores,
        ]);
    }
}
