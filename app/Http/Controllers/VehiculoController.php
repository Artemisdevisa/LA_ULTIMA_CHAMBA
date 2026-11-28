<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Http\Controllers\Concerns\ValidaCampos;
use App\Models\ColorVehiculo;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class VehiculoController extends Controller
{
    use RespondeTabla;
    use ValidaCampos;

    /**
     * Listado para DataTables con búsqueda y paginación en el navegador.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            $vehiculos = Vehiculo::with(['modelo.marca', 'color', 'tipo', 'imagenes'])->latest()->orderByDesc('id')->get();

            return response()->json([
                'siguienteCodigo' => $this->siguienteCodigo(),
                'data' => $vehiculos->map(function (Vehiculo $vehiculo): array {
                    $principal = $vehiculo->imagenes->firstWhere('es_perfil', true) ?? $vehiculo->imagenes->first();

                    return [
                        ...$vehiculo->only([
                            'id', 'nombre', 'codigo', 'placa', 'anio', 'estado', 'descripcion',
                            'modelo_id', 'color_id', 'tipo_vehiculo_id', 'capacidad_ocupantes',
                            'capacidad_carga', 'capacidad_combustible', 'capacidad_compactacion',
                        ]),
                        'marca' => $vehiculo->modelo?->marca?->nombre ?? '',
                        'modelo' => $vehiculo->modelo?->nombre ?? '',
                        'color' => $vehiculo->color?->nombre ?? '',
                        'tipo' => $vehiculo->tipo?->nombre ?? '',
                        'imagen_url' => $principal ? Storage::disk('public')->url($principal->imagen) : null,
                        'actualizar_url' => route('panel.vehiculos.listado.update', $vehiculo),
                        'eliminar_url' => route('panel.vehiculos.listado.destroy', $vehiculo),
                        'estado_url' => route('panel.vehiculos.listado.estado', $vehiculo),
                        'imagenes_url' => route('panel.vehiculos.listado.imagenes.index', $vehiculo),
                    ];
                }),
            ]);
        }

        return view('panel.vehiculos.vehiculos.Index', [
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
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $this->datosValidados($request);
        $datos['codigo'] = $this->siguienteCodigo();

        Vehiculo::create($datos);

        return $this->responderPanel($request, 'Vehículo registrado correctamente.', 'panel.vehiculos.listado', 201);
    }

    /**
     * Actualiza el vehículo indicado.
     */
    public function update(Request $request, Vehiculo $vehiculo): RedirectResponse|JsonResponse
    {
        $vehiculo->update($this->datosValidados($request, $vehiculo));

        return $this->responderPanel($request, 'Vehículo actualizado correctamente.', 'panel.vehiculos.listado');
    }

    /**
     * Invierte el estado del vehículo: Activo pasa a Inactivo y viceversa.
     */
    public function cambiarEstado(Request $request, Vehiculo $vehiculo): RedirectResponse|JsonResponse
    {
        $vehiculo->update(['estado' => ! $vehiculo->estado]);

        return $this->responderPanel($request, 'Estado actualizado correctamente.');
    }

    /**
     * Elimina el vehículo indicado junto con los archivos de sus imágenes.
     */
    public function destroy(Request $request, Vehiculo $vehiculo): RedirectResponse|JsonResponse
    {
        if ($vehiculo->programaciones()->exists()) {
            return $this->responderPanel($request, 'No se puede eliminar: el vehículo tiene programaciones.', 'panel.vehiculos.listado', 422);
        }

        if ($vehiculo->grupos()->exists()) {
            $grupos = $vehiculo->grupos()->pluck('nombre')->implode(', ');

            return $this->responderPanel($request, "No se puede eliminar: lo usa el grupo de personal {$grupos}. Puedes desactivarlo.", 'panel.vehiculos.listado', 422);
        }

        Storage::disk('public')->delete($vehiculo->imagenes()->pluck('imagen')->all());
        $vehiculo->delete();

        return $this->responderPanel($request, 'Vehículo eliminado correctamente.', 'panel.vehiculos.listado');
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

        // Un modelo inactivo, o de marca inactiva, solo se acepta si el vehículo ya lo tenía
        $modeloDisponible = function (string $atributo, mixed $modeloId, Closure $fallar) use ($vehiculo) {
            if ($vehiculo && (int) $modeloId === $vehiculo->modelo_id) {
                return;
            }

            $modelo = Modelo::with('marca')->find($modeloId);

            if ($modelo && ! $modelo->estado) {
                $fallar('El modelo está inactivo y no se puede usar en nuevos registros.');
            } elseif ($modelo && ! $modelo->marca?->estado) {
                $fallar('La marca de este modelo está inactiva y no se puede usar en nuevos registros.');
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
            'modelo_id' => ['required', 'exists:modelos,id', $modeloDisponible],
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
