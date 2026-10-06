<?php

namespace App\Http\Controllers;

use App\Models\Asistencia;
use App\Models\Personal;
use App\Models\Turno;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AsistenciaController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'personal_id' => 'nullable|exists:personal,id',
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date|after_or_equal:desde',
        ]);

        $asistencias = Asistencia::with(['personal', 'turno'])
            ->when($filtros['personal_id'] ?? null, fn ($consulta, $id) => $consulta->where('personal_id', $id))
            ->when($filtros['desde'] ?? null, fn ($consulta, $desde) => $consulta->whereDate('fecha', '>=', $desde))
            ->when($filtros['hasta'] ?? null, fn ($consulta, $hasta) => $consulta->whereDate('fecha', '<=', $hasta))
            ->orderByDesc('fecha')
            ->orderByDesc('hora_marcado')
            ->paginate(15)
            ->withQueryString();

        if ($request->ajax()) {
            return view('panel.personal.asistencias._tabla', ['asistencias' => $asistencias]);
        }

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
     * El propio personal marca su asistencia con DNI y contraseña. La fecha y la hora
     * las pone el servidor, así nadie puede marcar con otra hora.
     */
    public function marcar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'dni' => ['required', 'digits:8'],
            'password' => ['required', 'string'],
        ]);

        $persona = Personal::where('dni', $datos['dni'])->first();

        if (! $persona || ! $persona->password || ! Hash::check($datos['password'], $persona->password)) {
            return back()->withErrors(['dni' => 'DNI o contraseña incorrectos.'])->onlyInput('dni');
        }

        $ahora = now();

        if (! $persona->activo) {
            return back()->withErrors(['dni' => 'Tu cuenta está inactiva. Comunícate con el administrador.'])->onlyInput('dni');
        }

        if (! Personal::conContratoVigente($ahora->toDateString())->whereKey($persona->id)->exists()) {
            return back()->withErrors(['dni' => 'No tienes un contrato vigente. Comunícate con el administrador.'])->onlyInput('dni');
        }

        $asistencia = Asistencia::create($this->conMarcado([
            'fecha' => $ahora->toDateString(),
            'hora_marcado' => $ahora->format('H:i'),
            'estado' => 'presente',
            'personal_id' => $persona->id,
        ], $persona->id));

        return back()->with('marcado', [
            'nombre' => $persona->nombre_completo,
            'tipo' => $asistencia->tipo,
            'hora' => $ahora->format('H:i'),
            'fecha' => $ahora->format('d/m/Y'),
            'turno' => $asistencia->turno->nombre,
            'estado' => $asistencia->estado,
        ]);
    }

    /**
     * El turno se toma de la hora marcada y el tipo (entrada o salida) alterna según las marcas del día.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function conMarcado(array $datos, int $personalId, ?Asistencia $actual = null): array
    {
        $marcasDelDia = $this->marcasDelDia($personalId, $datos['fecha'], $actual);

        // Un ausente es el único registro del día: no puede tener marcaciones ni otro ausente.
        if ($datos['estado'] === 'ausente') {
            if ($marcasDelDia->isNotEmpty()) {
                throw ValidationException::withMessages(['estado' => 'Esta persona ya tiene registros ese día; no puede quedar como ausente.']);
            }

            $datos['hora_marcado'] = null;
            $datos['tipo'] = null;
            $datos['turno_id'] = null;

            return $datos;
        }

        if ($marcasDelDia->where('estado', 'ausente')->isNotEmpty()) {
            throw ValidationException::withMessages(['estado' => 'Esta persona está registrada como ausente ese día.']);
        }

        $hora = $datos['hora_marcado'].':00';
        $turno = Turno::all()->first(fn (Turno $turno) => $turno->contieneHora($hora));

        if (! $turno) {
            throw ValidationException::withMessages(['hora_marcado' => 'Esta hora no pertenece a ningún turno.']);
        }

        $tipo = $this->tipoSiguiente($marcasDelDia);
        $llegoTarde = $tipo === Asistencia::TIPO_ENTRADA && $turno->minutosDesdeInicio($hora) > Asistencia::MINUTOS_DE_TOLERANCIA;

        $datos['estado'] = $llegoTarde ? 'tardanza' : 'presente';
        $datos['tipo'] = $tipo;
        $datos['turno_id'] = $turno->id;

        return $datos;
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

        $marcasDelDia = $this->marcasDelDia($persona->id, $datos['fecha']);

        $registros = $marcasDelDia->sortBy('hora_marcado')
            ->map(fn (Asistencia $asistencia) => [
                'hora' => $asistencia->hora_marcado ? substr($asistencia->hora_marcado, 0, 5) : '—',
                'tipo' => $asistencia->tipo ? ucfirst($asistencia->tipo) : '—',
                'estado' => ucfirst($asistencia->estado),
            ])
            ->values();

        $tipo = $this->tipoSiguiente($marcasDelDia);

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

    /**
     * Las marcas de la persona ese día, sin la que se está editando.
     */
    private function marcasDelDia(int $personalId, string $fecha, ?Asistencia $actual = null): Collection
    {
        $consulta = Asistencia::where('personal_id', $personalId)->whereDate('fecha', $fecha);

        if ($actual) {
            $consulta->where('id', '!=', $actual->id);
        }

        return $consulta->get();
    }

    /**
     * Si hay más entradas que salidas, toca salida; si no, toca entrada.
     */
    private function tipoSiguiente(Collection $marcas): string
    {
        $entradas = $marcas->where('tipo', Asistencia::TIPO_ENTRADA)->count();
        $salidas = $marcas->where('tipo', Asistencia::TIPO_SALIDA)->count();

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
