<?php

namespace App\Http\Controllers;

use App\Models\Asistencia;
use App\Models\Personal;
use App\Models\Turno;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AsistenciaController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->input('buscar'));
        $filtros = $request->validate([
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date|after_or_equal:desde',
        ]);
        
        $consulta = Asistencia::with(['personal', 'turno']);

        if ($buscar !== '') {
            $consulta->whereHas('personal', function ($personal) use ($buscar) {
                $personal->where('nombres', 'like', "%{$buscar}%")
                    ->orWhere('apellido_paterno', 'like', "%{$buscar}%")
                    ->orWhere('apellido_materno', 'like', "%{$buscar}%")
                    ->orWhere('dni', 'like', "%{$buscar}%");
            });
        }

        // ... and fecha >= 
        if (! empty($filtros['desde'])) {
            $consulta->whereDate('fecha', '>=', $filtros['desde']);
        }

        // ... and fecha <= hasta
        if (! empty($filtros['hasta'])) {
            $consulta->whereDate('fecha', '<=', $filtros['hasta']);
        }

        // ... order by fecha desc, hora_marcado desc limit 15  (aquí se ejecuta)
        $asistencias = $consulta->orderByDesc('fecha')->orderByDesc('hora_marcado')->paginate(15)->withQueryString();

        return view('panel.personal.asistencias.Index', [
            'asistencias' => $asistencias,
            'personal' => Personal::ordenado()->get(),
            'filtros' => $filtros,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate(['personal_id' => ['required', 'exists:personal,id']] + $this->reglas());

        Asistencia::create($this->conMarcado($datos, $datos['personal_id']));

        return redirect()->route('panel.personal.asistencias.index')->with('exito', 'Asistencia registrada correctamente.');
    }

    public function update(Request $request, Asistencia $asistencia): RedirectResponse
    {
        $datos = $request->validate($this->reglas());

        $asistencia->update($this->conMarcado($datos, $asistencia->personal_id, $asistencia));

        return redirect()->route('panel.personal.asistencias.index')->with('exito', 'Asistencia actualizada correctamente.');
    }

    public function destroy(Asistencia $asistencia): RedirectResponse
    {
        $asistencia->delete();

        return redirect()->route('panel.personal.asistencias.index')->with('exito', 'Asistencia eliminada correctamente.');
    }

    /**
     * El turno se toma de la hora marcada y el tipo (entrada o salida) alterna según las marcas del día.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function conMarcado(array $datos, int $personalId, ?Asistencia $actual = null): array
    {
        $marcasDelDia = Asistencia::where('personal_id', $personalId)
            ->whereDate('fecha', $datos['fecha'])
            ->when($actual, fn ($consulta) => $consulta->whereKeyNot($actual->id));

        if ($datos['estado'] === 'ausente') {
            if ((clone $marcasDelDia)->entradasPresentes()->exists() || (clone $marcasDelDia)->where('tipo', Asistencia::TIPO_SALIDA)->exists()) {
                throw ValidationException::withMessages(['estado' => 'Esta persona ya tiene marcaciones ese día; no puede quedar como ausente.']);
            }

            return [...$datos, 'hora_marcado' => null, 'tipo' => null, 'turno_id' => null];
        }

        $hora = $datos['hora_marcado'].':00';
        $turno = Turno::all()->first(fn (Turno $turno) => $turno->contieneHora($hora));

        if (! $turno) {
            throw ValidationException::withMessages(['hora_marcado' => 'Esta hora no pertenece a ningún turno.']);
        }

        $tipo = $this->tipoSugerido($personalId, $datos['fecha'], $actual);
        $llegoTarde = $tipo === Asistencia::TIPO_ENTRADA && $turno->minutosDesdeInicio($hora) > Asistencia::MINUTOS_DE_TOLERANCIA;

        return [
            ...$datos,
            'estado' => $llegoTarde ? 'tardanza' : 'presente',
            'tipo' => $tipo,
            'turno_id' => $turno->id,
        ];
    }

    public function resumen(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'personal_id' => ['required', 'exists:personal,id'],
            'fecha' => ['required', 'date'],
            'hora_marcado' => ['nullable', 'date_format:H:i'],
        ]);

        $persona = Personal::with('funcion')->findOrFail($datos['personal_id']);
        $hora = isset($datos['hora_marcado']) ? $datos['hora_marcado'].':00' : null;
        $turno = $hora ? Turno::all()->first(fn (Turno $turno) => $turno->contieneHora($hora)) : null;

        $registros = Asistencia::where('personal_id', $persona->id)
            ->whereDate('fecha', $datos['fecha'])
            ->orderBy('hora_marcado')
            ->get()
            ->map(fn (Asistencia $asistencia) => [
                'hora' => $asistencia->hora_marcado ? substr($asistencia->hora_marcado, 0, 5) : '—',
                'tipo' => $asistencia->tipo ? ucfirst($asistencia->tipo) : '—',
                'estado' => ucfirst($asistencia->estado),
            ])
            ->values();

        $tipo = $this->tipoSugerido($persona->id, $datos['fecha']);

        return response()->json([
            'nombre' => $persona->nombre_completo,
            'dni' => $persona->dni,
            'email' => $persona->email,
            'telefono' => $persona->telefono ?? 'No registrado',
            'funcion' => $persona->funcion->nombre,
            'registros' => $registros,
            'turno' => $turno?->nombre ?? '—',
            'tipo' => ucfirst($tipo),
            'aviso' => $tipo === Asistencia::TIPO_ENTRADA
                ? 'Primer registro del turno: debe ser ENTRADA'
                : 'Siguiente registro: SALIDA',
        ]);
    }

    private function tipoSugerido(int $personalId, string $fecha, ?Asistencia $actual = null): string
    {
        $marcasDelDia = Asistencia::where('personal_id', $personalId)
            ->whereDate('fecha', $fecha)
            ->when($actual, fn ($consulta) => $consulta->whereKeyNot($actual->id));

        $entradas = (clone $marcasDelDia)->entradasPresentes()->count();
        $salidas = (clone $marcasDelDia)->whereIn('estado', ['presente', 'tardanza'])->where('tipo', Asistencia::TIPO_SALIDA)->count();

        return $entradas > $salidas ? Asistencia::TIPO_SALIDA : Asistencia::TIPO_ENTRADA;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function reglas(): array
    {
        return [
            'fecha' => ['required', 'date'],
            'hora_marcado' => ['nullable', 'required_if:estado,presente', 'date_format:H:i'],
            'estado' => ['required', Rule::in(Asistencia::ESTADOS_MANUALES)],
            'notas' => ['nullable', 'string', 'max:500'],
        ];
    }
}
