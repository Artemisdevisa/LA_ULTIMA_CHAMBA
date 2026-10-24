<?php

namespace App\Http\Controllers;

use App\Models\Feriado;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FeriadoController extends Controller
{
    /**
     * Listado paginado con búsqueda por descripción y filtro por año (el actual por defecto).
     */
    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q'));
        $anio = $request->has('anio') ? $request->integer('anio') : now()->year;

        $feriados = Feriado::query()
            ->when($busqueda !== '', fn ($consulta) => $consulta->where('descripcion', 'like', "%{$busqueda}%"))
            ->when($anio > 0, fn ($consulta) => $consulta->whereYear('fecha', $anio))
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
        ]);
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
