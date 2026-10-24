<?php

namespace App\Http\Controllers;

use App\Models\Feriado;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FeriadoController extends Controller
{
    /** Cuántos días hacia adelante cuentan como "próximos" en la tarjeta. */
    private const DIAS_PROXIMOS = 90;

    /**
     * Listado paginado con búsqueda por descripción y filtro por año (el actual por defecto).
     */
    public function index(Request $request): View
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
            ->paginate(20)
            ->withQueryString();

        $anios = Feriado::query()
            ->pluck('fecha')
            ->map(fn ($fecha) => $fecha->year)
            ->push(now()->year)
            ->unique()
            ->sortDesc()
            ->values();

        return view('panel.feriados.Index', [
            'feriados' => $feriados,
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

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->datosValidados($request);

        Feriado::create($datos);

        return redirect()->route('panel.feriados.index', ['anio' => substr($datos['fecha'], 0, 4)])
            ->with('exito', 'Feriado registrado correctamente.');
    }

    public function update(Request $request, Feriado $feriado): RedirectResponse
    {
        $datos = $this->datosValidados($request, $feriado);

        $feriado->update($datos);

        return redirect()->route('panel.feriados.index', ['anio' => substr($datos['fecha'], 0, 4)])
            ->with('exito', 'Feriado actualizado correctamente.');
    }

    public function destroy(Feriado $feriado): RedirectResponse
    {
        $feriado->delete();

        return back()->with('exito', 'Feriado eliminado correctamente.');
    }

    public function cambiarEstado(Request $request, Feriado $feriado): RedirectResponse|JsonResponse
    {
        $feriado->update(['activo' => ! $feriado->activo]);

        if ($request->wantsJson()) {
            return response()->json(['activo' => $feriado->activo]);
        }

        return back()->with('exito', $feriado->activo ? 'Feriado activado correctamente.' : 'Feriado desactivado correctamente.');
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

        $datos['activo'] = $request->boolean('activo');

        return $datos;
    }
}
