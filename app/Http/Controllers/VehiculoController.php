<?php

namespace App\Http\Controllers;

use App\Models\ColorVehiculo;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $filas = $filas > 0 ? min($filas, 100) : 10;

        // select * from vehicle
        $consulta = Vehiculo::with(['modelo.marca', 'color', 'tipo', 'imagenes']);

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
            'marcas' => Marca::orderBy('nombre')->get(),
            'modelos' => Modelo::with('marca')->orderBy('nombre')->get(),
            'colores' => ColorVehiculo::orderBy('nombre')->get(),
            'tipos' => TipoVehiculo::orderBy('nombre')->get(),
            'siguienteCodigo' => $this->siguienteCodigo(),
        ]);
    }

    /**
     * Registra un vehículo nuevo.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $this->datosValidados($request);
        $datos['codigo'] = $this->siguienteCodigo();

        Vehiculo::create($datos);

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
     * Invierte el estado del vehículo: Activo pasa a Inactivo y viceversa.
     */
    public function cambiarEstado(Vehiculo $vehiculo): RedirectResponse
    {
        $vehiculo->update(['estado' => ! $vehiculo->estado]);

        return back()->with('exito', 'Estado actualizado correctamente.');
    }

    /**
     * Elimina el vehículo indicado junto con los archivos de sus imágenes.
     */
    public function destroy(Vehiculo $vehiculo): RedirectResponse
    {
        if ($vehiculo->programaciones()->exists()) {
            return redirect()
                ->route('panel.vehiculos.listado')
                ->with('error', 'No se puede eliminar: el vehículo tiene programaciones.');
        }

        Storage::disk('public')->delete($vehiculo->imagenes()->pluck('imagen')->all());
        $vehiculo->delete();

        return redirect()
            ->route('panel.vehiculos.listado')
            ->with('exito', 'Vehículo eliminado correctamente.');
    }

    /**
     * Código correlativo según el último id: 7 => VEH-0008.
     */
    private function siguienteCodigo(): string
    {
        return 'VEH-'.str_pad((Vehiculo::max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Reglas compartidas por el registro y la edición.
     *
     * @return array<string, mixed>
     */
    private function datosValidados(Request $request, ?Vehiculo $vehiculo = null): array
    {
        $placaUnica = 'unique:vehicle,placa'.($vehiculo ? ','.$vehiculo->id : '');
        $nombreUnico = 'unique:vehicle,nombre'.($vehiculo ? ','.$vehiculo->id : '');

        // La placa se guarda en mayúsculas: abc123 => ABC123
        $request->merge(['placa' => strtoupper(trim((string) $request->input('placa')))]);

        // Formatos válidos: ABC123, A1B 123 y A1B 12C
        $placaFormato = 'regex:/^([A-Z]{3}[0-9]{3}|[A-Z][0-9][A-Z] [0-9]{3}|[A-Z][0-9][A-Z] [0-9]{2}[A-Z])$/';

        return $request->validate([
            'placa' => ['required', 'string', 'max:7', $placaFormato, $placaUnica],
            'nombre' => ['required', 'string', 'max:100', $nombreUnico],
            'anio' => ['required', 'integer', 'min:1950', 'max:'.(date('Y') + 1)],
            'capacidad_ocupantes' => ['required', 'integer', 'min:1'],
            'capacidad_carga' => ['required', 'integer', 'min:0'],
            'capacidad_combustible' => ['required', 'integer', 'min:0'],
            'capacidad_compactacion' => ['required', 'integer', 'min:0'],
            'descripcion' => ['required', 'string', 'max:255'],
            'modelo_id' => ['required', 'exists:modelos,id'],
            'color_id' => ['required', 'exists:color_vehicle,id'],
            'tipo_vehiculo_id' => ['required', 'exists:tipo_vehiculo,id'],
        ]);
    }
}
