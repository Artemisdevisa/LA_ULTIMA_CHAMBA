<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ValidaCampos;
use App\Models\ColorVehiculo;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class VehiculoController extends Controller
{
    use ValidaCampos;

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
     * Valida el formulario completo con las reglas del registro o de la edición.
     *
     * @return array<string, mixed>
     */
    private function datosValidados(Request $request, ?Vehiculo $vehiculo = null): array
    {
        // La placa se guarda en mayúsculas: abc123 => ABC123
        $request->merge(['placa' => $this->normalizarCampo('placa', $request->input('placa'))]);

        return $request->validate($this->reglas($vehiculo));
    }

    /**
     * Reglas de cada campo: las usan el guardado y la validación en vivo de cada campo.
     *
     * @return array<string, mixed>
     */
    private function reglas(?Vehiculo $vehiculo = null): array
    {
        $nombreUnico = 'unique:vehicle,nombre'.($vehiculo ? ','.$vehiculo->id : '');

        // Formatos válidos: XXXXXX, XX-XXXX y XXX-XXX (letras o dígitos)
        $placaFormato = 'regex:/^([A-Z0-9]{6}|[A-Z0-9]{2}-[A-Z0-9]{4}|[A-Z0-9]{3}-[A-Z0-9]{3})$/';

        // ABC123 y ABC-123 son la misma placa: se compara sin el guion
        $placaUnica = function (string $atributo, mixed $placa, Closure $fallar) use ($vehiculo) {
            $repetida = Vehiculo::whereRaw("REPLACE(placa, '-', '') = ?", [str_replace('-', '', (string) $placa)])
                ->when($vehiculo, fn ($consulta) => $consulta->where('id', '!=', $vehiculo->id))
                ->exists();

            if ($repetida) {
                $fallar('Ya existe un vehículo con esta placa.');
            }
        };

        return [
            'placa' => ['required', 'string', 'max:7', $placaFormato, $placaUnica],
            'nombre' => ['required', 'string', 'max:100', $nombreUnico],
            'anio' => ['required', 'integer', 'min:1950', 'max:'.(date('Y') + 1)],
            'capacidad_ocupantes' => ['required', 'integer', 'min:1', 'max:10'],
            // Toneladas, con hasta 2 decimales (7.5 Tn)
            'capacidad_carga' => ['required', 'numeric', 'min:0', 'max:9999.99', 'decimal:0,2'],
            // Litros
            'capacidad_combustible' => ['required', 'integer', 'min:0', 'max:9999'],
            // Toneladas, con hasta 2 decimales
            'capacidad_compactacion' => ['required', 'numeric', 'min:0', 'max:9999.99', 'decimal:0,2'],
            'descripcion' => ['required', 'string', 'max:255'],
            'estado' => ['sometimes', 'boolean'],
            'modelo_id' => ['required', 'exists:modelos,id'],
            'color_id' => ['required', 'exists:color_vehicle,id'],
            'tipo_vehiculo_id' => ['required', 'exists:tipo_vehiculo,id'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function reglasPorCampo(?int $id = null, array $contexto = []): array
    {
        return $this->reglas($id ? Vehiculo::find($id) : null);
    }

    protected function normalizarCampo(string $campo, mixed $valor): mixed
    {
        return $campo === 'placa' ? strtoupper(trim((string) $valor)) : (is_string($valor) ? trim($valor) : $valor);
    }
}
