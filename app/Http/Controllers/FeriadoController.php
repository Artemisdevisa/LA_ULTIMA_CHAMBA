<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\Feriado;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FeriadoController extends Controller
{
    use RespondeTabla;

    /** Cuántos días hacia adelante cuentan como "próximos" en la tarjeta. */
    private const DIAS_PROXIMOS = 90;

    /**
     * Listado con búsqueda por descripción y filtros por año (el actual por defecto), fechas y estado.
     * La página carga vacía y la tabla (DataTables) pide los datos en JSON con los filtros elegidos.
     */
    public function index(Request $request): View|JsonResponse
    {
        $busqueda = trim((string) $request->query('q'));
        $anio = $request->has('anio') ? $request->integer('anio') : now()->year;

        // Filtros opcionales: rango de fechas y estado. Un filtro mal escrito no rompe la pantalla: se ignora y se avisa.
        $errores = Validator::make($request->query(), [
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'estado' => ['nullable', Rule::in(['activo', 'inactivo'])],
        ], [
            'desde.date' => 'La fecha «desde» no es válida.',
            'hasta.date' => 'La fecha «hasta» no es válida.',
            'hasta.after_or_equal' => 'La fecha «hasta» debe ser igual o posterior a «desde».',
            'estado.in' => 'El estado debe ser Activo o Inactivo.',
        ])->errors();

        $desde = $errores->has('desde') ? null : ($request->query('desde') ?: null);
        $hasta = $errores->has('hasta') ? null : ($request->query('hasta') ?: null);
        $estado = $errores->has('estado') ? null : ($request->query('estado') ?: null);

        // Con un rango de fechas el filtro por año no aplica (el rango manda)
        if ($desde || $hasta) {
            $anio = 0;
        }

        $feriados = Feriado::query()
            ->when($busqueda !== '', fn ($consulta) => $consulta->where('descripcion', 'like', "%{$busqueda}%"))
            ->when($anio > 0, fn ($consulta) => $consulta->whereYear('fecha', $anio))
            ->when($desde, fn ($consulta) => $consulta->whereDate('fecha', '>=', $desde))
            ->when($hasta, fn ($consulta) => $consulta->whereDate('fecha', '<=', $hasta))
            ->when($estado, fn ($consulta) => $consulta->where('activo', $estado === 'activo'))
            ->orderBy('fecha')
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $feriados->map(fn (Feriado $feriado): array => $this->filaParaTabla($feriado)),
                'resumen' => $this->resumenParaJson(),
                'anio' => $anio,
                'erroresDeFiltro' => $errores->all(),
            ]);
        }

        $anios = Feriado::query()
            ->pluck('fecha')
            ->map(fn ($fecha) => $fecha->year)
            ->push(now()->year)
            ->unique()
            ->sortDesc()
            ->values();

        return view('panel.feriados.Index', [
            'busqueda' => $busqueda,
            'anio' => $anio,
            'anios' => $anios,
            'desde' => $desde,
            'hasta' => $hasta,
            'estado' => $estado,
            'erroresDeFiltro' => $errores,
            'resumen' => $this->resumen(),
        ]);
    }

    /**
     * Cifras de las tarjetas: no cambian con el filtro de año, siempre cuentan todos los feriados.
     *
     * @return array{total: int, activos: int, proximos: int, siguiente: ?Feriado, anio_actual: int, del_anio: int}
     */
    private function resumen(): array
    {
        $hoy = now()->toDateString();

        $proximos = Feriado::activos()->whereDate('fecha', '>=', $hoy)->whereDate('fecha', '<=', now()->addDays(self::DIAS_PROXIMOS)->toDateString());

        return [
            'total' => Feriado::count(),
            'activos' => Feriado::activos()->count(),
            'proximos' => (clone $proximos)->count(),
            'siguiente' => Feriado::activos()->whereDate('fecha', '>=', $hoy)->orderBy('fecha')->first(),
            'anio_actual' => now()->year,
            'del_anio' => Feriado::whereYear('fecha', now()->year)->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function filaParaTabla(Feriado $feriado): array
    {
        return [
            'id' => $feriado->id,
            'fecha' => $feriado->fecha->format('Y-m-d'),
            'descripcion' => $feriado->descripcion,
            'activo' => (int) $feriado->activo,
            'estado' => (bool) $feriado->activo,
            'nombre' => $feriado->descripcion.' ('.$feriado->fecha->format('d/m/Y').')',
            'fecha_texto' => ['mostrar' => $feriado->fecha->format('d/m/Y'), 'ordenar' => $feriado->fecha->getTimestamp()],
            'dia' => $feriado->fecha->locale('es')->dayName,
            'creacion' => [
                'mostrar' => ($feriado->created_at?->format('d/m/Y') ?? '—').' '.($feriado->created_at?->format('H:i') ?? ''),
                'ordenar' => $feriado->created_at?->getTimestamp() ?? 0,
            ],
            'actualizar_url' => route('panel.feriados.update', $feriado),
            'eliminar_url' => route('panel.feriados.destroy', $feriado),
            'estado_url' => route('panel.feriados.estado', $feriado),
        ];
    }

    /**
     * Las cifras de las tarjetas en JSON, para repintarlas después de cada cambio sin recargar la página.
     *
     * @return array{total: int, activos: int, proximos: int, siguiente: ?string, anio_actual: int, del_anio: int}
     */
    private function resumenParaJson(): array
    {
        $resumen = $this->resumen();

        return [
            ...$resumen,
            'siguiente' => $resumen['siguiente']
                ? $resumen['siguiente']->fecha->format('d/m/Y').' · '.$resumen['siguiente']->descripcion
                : null,
        ];
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $this->datosValidados($request);

        Feriado::create($datos);

        return $request->expectsJson()
            ? $this->responderPanel($request, 'Feriado registrado correctamente.', null, 201)
            : redirect()->route('panel.feriados.index', ['anio' => substr($datos['fecha'], 0, 4)])->with('exito', 'Feriado registrado correctamente.');
    }

    public function update(Request $request, Feriado $feriado): RedirectResponse|JsonResponse
    {
        $datos = $this->datosValidados($request, $feriado);

        $feriado->update($datos);

        return $request->expectsJson()
            ? $this->responderPanel($request, 'Feriado actualizado correctamente.')
            : redirect()->route('panel.feriados.index', ['anio' => substr($datos['fecha'], 0, 4)])->with('exito', 'Feriado actualizado correctamente.');
    }

    public function destroy(Request $request, Feriado $feriado): RedirectResponse|JsonResponse
    {
        $feriado->delete();

        return $this->responderPanel($request, 'Feriado eliminado correctamente.');
    }

    public function cambiarEstado(Request $request, Feriado $feriado): RedirectResponse|JsonResponse
    {
        $feriado->update(['activo' => ! $feriado->activo]);

        $mensaje = $feriado->activo ? 'Feriado activado correctamente.' : 'Feriado desactivado correctamente.';

        return $request->expectsJson()
            ? response()->json(['message' => $mensaje, 'activo' => $feriado->activo])
            : $this->responderPanel($request, $mensaje);
    }

    /**
     * Agrega los feriados nacionales del año elegido (el actual si no se indica). Los que ya existen se
     * respetan tal como están (por ejemplo, uno que se desactivó a propósito no se vuelve a activar).
     */
    public function cargar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'anio' => ['nullable', 'integer', 'between:2000,2100'],
        ], [
            'anio.between' => 'Elige un año entre 2000 y 2100.',
            'anio.integer' => 'Elige un año válido.',
        ]);

        $anio = (int) ($datos['anio'] ?? now()->year);
        $agregados = Feriado::cargarOficiales($anio);

        $mensaje = $agregados > 0
            ? "Se cargaron {$agregados} feriados del {$anio}."
            : "Los feriados del {$anio} ya estaban cargados.";

        return redirect()->route('panel.feriados.index', ['anio' => $anio])->with('exito', $mensaje);
    }

    /**
     * Reglas compartidas por el registro y la edición.
     *
     * @return array{fecha: string, descripcion: string, activo: bool}
     */
    private function datosValidados(Request $request, ?Feriado $feriado = null): array
    {
        $datos = $request->validate([
            'fecha' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:2000-01-01',
                'before_or_equal:2100-12-31',
                Rule::unique('feriados', 'fecha')->ignore($feriado?->id),
            ],
            'descripcion' => ['required', 'string', 'min:3', 'max:150'],
            'activo' => ['sometimes', 'boolean'],
        ], [
            'fecha.unique' => 'Ya existe un feriado registrado en esa fecha.',
        ]);

        // El estado se cambia desde la fila del listado: al registrar empieza activo y al editar se conserva
        $datos['activo'] = $request->has('activo') ? $request->boolean('activo') : ($feriado?->activo ?? true);

        return $datos;
    }
}
