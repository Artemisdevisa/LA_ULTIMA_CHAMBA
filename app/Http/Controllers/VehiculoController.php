<?php

namespace App\Http\Controllers;

use App\Models\ColorVehiculo;
use App\Models\Modelo;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehiculoController extends Controller
{
    /**
     * Listado paginado, con búsqueda por placa o modelo y filtro por tipo.
     */
    public function index(Request $request): View
    {
        $vehiculos = Vehiculo::with(['modelo.marca', 'color', 'tipo'])
            ->when($request->string('buscar')->trim()->value(), function ($consulta, string $termino) {
                $consulta->where(function ($filtro) use ($termino) {
                    $filtro->where('placa', 'like', "%{$termino}%")
                        ->orWhereHas('modelo', fn ($modelo) => $modelo->where('nombre', 'like', "%{$termino}%"));
                });
            })
            ->when($request->integer('tipo'), fn ($consulta, int $tipo) => $consulta->where('tipo_vehiculo_id', $tipo))
            ->latest()
            ->paginate($this->filasPorPagina($request))
            ->withQueryString();

        return view('panel.vehiculos.vehiculos.Index', [
            'vehiculos' => $vehiculos,
            'modelos' => Modelo::with('marca')->orderBy('nombre')->get(),
            'colores' => ColorVehiculo::orderBy('nombre')->get(),
            'tipos' => TipoVehiculo::orderBy('nombre')->get(),
        ]);
    }

    /**
     * Registra un vehículo nuevo.
     */
    public function store(Request $request): RedirectResponse
    {
        Vehiculo::create($this->datosValidados($request));

        return redirect()
            ->route('panel.vehiculos.listado')
            ->with('exito', 'Vehículo registrado correctamente.');
    }

    /**
     * Actualiza el vehículo indicado.
     */
    public function update(Request $request, Vehiculo $vehiculo): RedirectResponse
    {
        $vehiculo->update($this->datosValidados($request, $vehiculo));

        return redirect()
            ->route('panel.vehiculos.listado')
            ->with('exito', 'Vehículo actualizado correctamente.');
    }

    /**
     * Elimina el vehículo indicado.
     */
    public function destroy(Vehiculo $vehiculo): RedirectResponse
    {
        $vehiculo->delete();

        return redirect()
            ->route('panel.vehiculos.listado')
            ->with('exito', 'Vehículo eliminado correctamente.');
    }

    /**
     * Filas que pide el usuario, acotadas entre 1 y 100 para no romper el listado.
     */
    private function filasPorPagina(Request $request): int
    {
        $filas = $request->integer('filas');

        return $filas > 0 ? min($filas, 100) : 10;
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
        ]);
    }
}
