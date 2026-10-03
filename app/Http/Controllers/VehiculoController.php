<?php

namespace App\Http\Controllers;

use App\Models\ColorVehiculo;
use App\Models\Modelo;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class VehiculoController extends Controller
{
    /**
     * Listado paginado, con búsqueda por placa o modelo y filtro por tipo.
     */
    public function index(Request $request): View
    {
        // Filtros de la URL, ej: ?buscar=ABC&tipo=2&filas=10
        $buscar = trim((string) $request->input('buscar'));
        $tipo = $request->integer('tipo');
        $filas = $request->integer('filas');
        $filas = $filas > 0 ? min($filas, 10) : 10;

        // select * from vehicle
        $consulta = Vehiculo::with(['modelo.marca', 'color', 'tipo', 'imagenPrincipal']);

        // ... where (placa like '%ABC%' or el nombre del modelo like '%ABC%')
        if ($buscar !== '') {
            $consulta->where(fn ($filtro) => $filtro
                ->where('placa', 'like', "%{$buscar}%")
                ->orWhereRelation('modelo', 'nombre', 'like', "%{$buscar}%"));
        }

        // ... and tipo_vehiculo_id = 2
        if ($tipo) {
            $consulta->where('tipo_vehiculo_id', $tipo);
        }

        // ... order by created_at desc limit 10  (aquí se ejecuta)
        $vehiculos = $consulta->latest()->paginate($filas)->withQueryString();

        // Datos para la tabla y para los <select> del modal
        return view('panel.vehiculos.vehiculos.Index', [
            'vehiculos' => $vehiculos,
            'modelos' => Modelo::with('marca')->orderBy('nombre')->get(),
            'colores' => ColorVehiculo::orderBy('nombre')->get(),
            'tipos' => TipoVehiculo::orderBy('nombre')->get(),
        ]);
    }

    /**
     * Registra un vehículo nuevo con sus imágenes.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $this->datosValidados($request);

        $vehiculo = Vehiculo::create(Arr::except($datos, 'imagenes'));
        $vehiculo->agregarImagenes($request->file('imagenes', []));

        return redirect()
            ->route('panel.vehiculos.listado')
            ->with('exito', 'Vehículo registrado correctamente.');
    }

    /**
     * Actualiza el vehículo indicado; las imágenes nuevas se suman a las que ya tiene.
     */
    public function update(Request $request, Vehiculo $vehiculo): RedirectResponse
    {
        $datos = $this->datosValidados($request, $vehiculo);

        $vehiculo->update(Arr::except($datos, 'imagenes'));
        $vehiculo->agregarImagenes($request->file('imagenes', []));

        return redirect()
            ->route('panel.vehiculos.listado')
            ->with('exito', 'Vehículo actualizado correctamente.');
    }

    /**
     * Elimina el vehículo indicado junto con los archivos de sus imágenes.
     */
    public function destroy(Vehiculo $vehiculo): RedirectResponse
    {
        Storage::disk('public')->delete($vehiculo->imagenes()->pluck('imagen')->all());
        $vehiculo->delete();

        return redirect()
            ->route('panel.vehiculos.listado')
            ->with('exito', 'Vehículo eliminado correctamente.');
    }

    /**
     * Reglas compartidas por el registro y la edición.
     *
     * @return array<string, mixed>
     */
    private function datosValidados(Request $request, ?Vehiculo $vehiculo = null): array
    {
        $placaUnica = 'unique:vehicle,placa'.($vehiculo ? ','.$vehiculo->id : '');

        return $request->validate([
            'placa' => ['required', 'string', 'max:7', $placaUnica],
            'anio' => ['required', 'integer', 'min:1950', 'max:'.(date('Y') + 1)],
            'capacidad_ocupantes' => ['required', 'integer', 'min:1'],
            'capacidad_carga' => ['required', 'integer', 'min:0'],
            'descripcion' => ['required', 'string', 'max:255'],
            'estado' => ['required', 'boolean'],
            'modelo_id' => ['required', 'exists:modelos,id'],
            'color_id' => ['required', 'exists:color_vehicle,id'],
            'tipo_vehiculo_id' => ['required', 'exists:tipo_vehiculo,id'],
            'imagenes' => ['nullable', 'array', 'max:10'],
            'imagenes.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}
