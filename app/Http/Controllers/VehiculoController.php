<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Http\Controllers\Concerns\ValidaCampos;
use App\Models\ColorVehiculo;
use App\Models\HorarioMantenimiento;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\Recorrido;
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
                        'color_rgb' => $vehiculo->color?->color_rgb ?? '',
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
     * Invierte el estado del vehículo: Activo pasa a Inactivo y viceversa. No se desactiva mientras tenga
     * días de recolección sin completar; si está en grupos de personal, se desactiva pero se avisa.
     */
    public function cambiarEstado(Request $request, Vehiculo $vehiculo): RedirectResponse|JsonResponse
    {
        if ($vehiculo->estado) {
            $diasSinCompletar = Recorrido::where('vehiculo_id', $vehiculo->id)
                ->whereIn('estado', ['pendiente', 'en_curso'])
                ->where(fn ($consulta) => $consulta->where('estado', 'en_curso')->orWhereDate('fecha_ejecucion', '>=', today()))
                ->orderBy('fecha_ejecucion')
                ->get();

            if ($diasSinCompletar->isNotEmpty()) {
                $proximo = $diasSinCompletar->first()->fecha_ejecucion->format('d/m/Y');

                return $this->responderPanel($request, "No se puede desactivar: el vehículo {$vehiculo->placa} tiene {$diasSinCompletar->count()} día(s) de recolección sin completar (el próximo, {$proximo}). Reemplázalo en Cambios o espera a que se completen.", null, 422);
            }
        }

        $vehiculo->update(['estado' => ! $vehiculo->estado]);

        $mensaje = $vehiculo->estado ? 'Vehículo activado correctamente.' : 'Vehículo desactivado correctamente.';
        $aviso = $vehiculo->estado ? null : $this->avisoDeGrupos($vehiculo);

        return $request->expectsJson()
            ? response()->json(['message' => $mensaje, 'aviso' => $aviso])
            : $this->responderPanel($request, trim($mensaje.' '.$aviso));
    }

    /**
     * Si el vehículo está en grupos de personal activos, el texto que avisa que hay que cambiarlo allí
     * (con él inactivo el grupo ya no puede generar programaciones). Null si no está en ninguno.
     */
    private function avisoDeGrupos(Vehiculo $vehiculo): ?string
    {
        $grupos = $vehiculo->grupos()->where('activo', true)->pluck('nombre');

        if ($grupos->isEmpty()) {
            return null;
        }

        return "El vehículo {$vehiculo->placa} está en ".($grupos->count() === 1 ? 'el grupo ' : 'los grupos ')
            .$grupos->map(fn ($nombre) => "«{$nombre}»")->implode(', ')
            .'. Cámbialo allí para que el grupo pueda seguir programando.';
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

        // Días de recolección que lo usan aunque su programación tenga otro vehículo (reemplazo en Cambios)
        if (Recorrido::where('vehiculo_id', $vehiculo->id)->exists()) {
            return $this->responderPanel($request, 'No se puede eliminar: el vehículo tiene días de recolección asignados. Puedes desactivarlo.', 'panel.vehiculos.listado', 422);
        }

        if (HorarioMantenimiento::where('vehiculo_id', $vehiculo->id)->exists()) {
            return $this->responderPanel($request, 'No se puede eliminar: el vehículo tiene horarios de mantenimiento. Puedes desactivarlo.', 'panel.vehiculos.listado', 422);
        }

        // Los archivos se borran después: si el borrado fallara, el vehículo conserva sus fotos
        $imagenes = $vehiculo->imagenes()->pluck('imagen')->all();
        $vehiculo->delete();
        Storage::disk('public')->delete($imagenes);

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

        // Un tipo inactivo solo se acepta si el vehículo ya lo tenía
        $tipoDisponible = function (string $atributo, mixed $tipoId, Closure $fallar) use ($vehiculo) {
            if ($vehiculo && (int) $tipoId === $vehiculo->tipo_vehiculo_id) {
                return;
            }

            if (TipoVehiculo::where('id', $tipoId)->where('estado', false)->exists()) {
                $fallar('El tipo de vehículo está inactivo y no se puede usar en nuevos registros.');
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
            'tipo_vehiculo_id' => ['required', 'exists:tipo_vehiculo,id', $tipoDisponible],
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
