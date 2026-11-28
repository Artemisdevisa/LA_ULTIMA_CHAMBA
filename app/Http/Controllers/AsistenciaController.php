<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\Asistencia;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Turno;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AsistenciaController extends Controller
{
    use RespondeTabla;

    public function index(Request $request): View|JsonResponse
    {
        $filtros = $request->validate([
            'personal_id' => 'nullable|exists:personal,id',
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date|after_or_equal:desde',
        ]);

        // Sin filtros en la URL se muestra el día de hoy; si el usuario limpia las fechas, se ven todas.
        if (! $request->has(['desde', 'hasta'])) {
            $filtros['desde'] = $filtros['hasta'] = now()->toDateString();
        }

        $asistencias = Asistencia::with(['personal', 'turno'])
            ->when($filtros['personal_id'] ?? null, fn ($consulta, $id) => $consulta->where('personal_id', $id))
            ->when($filtros['desde'] ?? null, fn ($consulta, $desde) => $consulta->whereDate('fecha', '>=', $desde))
            ->when($filtros['hasta'] ?? null, fn ($consulta, $hasta) => $consulta->whereDate('fecha', '<=', $hasta))
            ->orderByDesc('fecha')
            ->orderByDesc('hora_marcado')
            ->get();

        if ($request->expectsJson()) {
            return response()->json(['data' => $asistencias->map(fn (Asistencia $asistencia): array => $this->filaParaTabla($asistencia))]);
        }

        return view('panel.personal.asistencias.Index', [
            'personal' => Personal::ordenado()->get(),
            'filtros' => $filtros,
            'turnos' => Turno::orderBy('hora_inicio')->get(['id', 'nombre', 'hora_inicio', 'hora_fin']),
            'toleranciaTardanza' => Asistencia::MINUTOS_DE_TOLERANCIA,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function filaParaTabla(Asistencia $asistencia): array
    {
        $hora = $asistencia->hora_marcado ? substr($asistencia->hora_marcado, 0, 5) : null;

        return [
            'id' => $asistencia->id,
            'personal_id' => $asistencia->personal_id,
            'personal' => $asistencia->personal->nombre_completo,
            'nombre' => 'la asistencia del '.$asistencia->fecha->format('d/m/Y').' de '.$asistencia->personal->nombre_completo,
            'dni' => $asistencia->personal->dni,
            'fecha' => $asistencia->fecha->format('Y-m-d'),
            'fecha_orden' => $asistencia->fecha->format('Y-m-d').' '.($hora ?? '00:00'),
            'fecha_texto' => $asistencia->fecha->format('d/m/Y'),
            'hora_marcado' => $hora ?? '',
            'hora' => $hora ?? '—',
            'tipo_texto' => $asistencia->tipo ? ucfirst($asistencia->tipo) : '—',
            'turno_nombre' => $asistencia->turno?->nombre ?? '—',
            'estado' => $asistencia->estado,
            'estado_texto' => ucfirst($asistencia->estado),
            'notas' => $asistencia->notas ?? '',
            'notas_texto' => $asistencia->notas ?? '—',
            'actualizar_url' => route('panel.personal.asistencias.update', $asistencia),
            'eliminar_url' => route('panel.personal.asistencias.destroy', $asistencia),
        ];
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $request->validate(['personal_id' => ['required', 'exists:personal,id']] + $this->reglas(), $this->mensajesDeValidacion());

        Asistencia::create($this->conMarcado($datos, $datos['personal_id']));

        return $this->responderPanel($request, 'Asistencia registrada correctamente.', 'panel.personal.asistencias.index', 201);
    }

    public function update(Request $request, Asistencia $asistencia): RedirectResponse|JsonResponse
    {
        $datos = $request->validate($this->reglas(), $this->mensajesDeValidacion());

        $asistencia->update($this->conMarcado($datos, $asistencia->personal_id, $asistencia));

        return $this->responderPanel($request, 'Asistencia actualizada correctamente.', 'panel.personal.asistencias.index');
    }

    public function destroy(Request $request, Asistencia $asistencia): RedirectResponse|JsonResponse
    {
        $asistencia->delete();

        return $this->responderPanel($request, 'Asistencia eliminada correctamente.', 'panel.personal.asistencias.index');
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
     * El tipo alterna según las marcas del día y el turno sale de la hora, salvo que el administrador
     * lo ajuste. Una salida cierra la última entrada, así que toma su turno aunque se marque en otra hora.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function conMarcado(array $datos, int $personalId, ?Asistencia $actual = null): array
    {
        $marcasDelDia = $this->marcasDelDia($personalId, $datos['fecha'], $actual);
        $hora = $datos['hora_marcado'].':00';

        if ($datos['fecha'] === now()->toDateString() && $hora > now()->format('H:i:s')) {
            throw ValidationException::withMessages(['hora_marcado' => 'La hora no puede ser futura.']);
        }

        $tipo = $datos['tipo'] ?? $this->tipoSiguiente($marcasDelDia);
        $turno = $this->turnoDeLaMarca($datos, $tipo, $marcasDelDia, $hora);

        if (! $turno) {
            throw ValidationException::withMessages(['hora_marcado' => 'Esta hora no pertenece a ningún turno.']);
        }

        $this->validarProgramacionDelTurno($personalId, $datos['fecha'], $turno);

        $anterior = $marcasDelDia->where('turno_id', $turno->id)->where('hora_marcado', '<', $hora)->sortBy('hora_marcado')->last();

        if ($anterior && $anterior->tipo === $tipo) {
            throw ValidationException::withMessages(['tipo' => "Ya hay una marca de \"{$tipo}\" sin su contraparte justo antes, en ese turno."]);
        }

        if ($tipo === Asistencia::TIPO_SALIDA && ! $anterior) {
            throw ValidationException::withMessages(['tipo' => 'No se puede marcar salida sin una entrada previa en este turno.']);
        }

        if ($marcasDelDia->where('turno_id', $turno->id)->where('estado', 'ausente')->isNotEmpty()) {
            throw ValidationException::withMessages(['estado' => 'Esta persona está registrada como ausente en este turno.']);
        }

        $llegoTarde = $tipo === Asistencia::TIPO_ENTRADA && $turno->minutosDesdeInicio($hora) > Asistencia::MINUTOS_DE_TOLERANCIA;

        $datos['estado'] = $llegoTarde ? 'tardanza' : 'presente';
        $datos['tipo'] = $tipo;
        $datos['turno_id'] = $turno->id;

        return $datos;
    }

    /**
     * Prioridad: el turno que eligió el administrador; si es una salida, el de su última entrada;
     * si no, el turno que contiene la hora.
     *
     * @param  array<string, mixed>  $datos
     */
    private function turnoDeLaMarca(array $datos, string $tipo, Collection $marcasDelDia, ?string $hora): ?Turno
    {
        if (! empty($datos['turno_id'])) {
            $turno = Turno::find($datos['turno_id']);

            return ! $turno || ! $hora || $turno->contieneHora($hora) ? $turno : null;
        }

        $ultimaEntrada = $marcasDelDia->where('tipo', Asistencia::TIPO_ENTRADA)
            ->when($hora, fn ($marcas) => $marcas->where('hora_marcado', '<', $hora))
            ->sortBy('hora_marcado')->last();

        if ($tipo === Asistencia::TIPO_SALIDA && $ultimaEntrada?->turno_id) {
            return Turno::find($ultimaEntrada->turno_id);
        }

        return $hora ? Turno::all()->first(fn (Turno $turno) => $turno->contieneHora($hora)) : null;
    }

    /**
     * Solo Conductores y Ayudantes se programan: si la función tiene Programación, debe tener
     * una vigente para ese día de la semana y ese turno, o el turno fue inventado para la marca.
     */
    private function validarProgramacionDelTurno(int $personalId, string $fecha, Turno $turno): void
    {
        $persona = Personal::with('funcion')->find($personalId);

        if (! $persona || ! in_array($persona->funcion?->nombre, ['Conductor', 'Ayudante'], true)) {
            return;
        }

        $dia = Programacion::DIAS_SEMANA[Carbon::parse($fecha)->dayOfWeekIso - 1];

        $tieneProgramacion = Programacion::whereJsonContains('dias_semana', $dia)
            ->where('fecha_inicio', '<=', $fecha)
            ->where('fecha_termino', '>=', $fecha)
            ->where('turno_id', $turno->id)
            ->where(fn ($consulta) => $consulta->where('conductor_id', $personalId)
                ->orWhereHas('ayudantes', fn ($ayudantes) => $ayudantes->where('personal.id', $personalId)))
            ->exists();

        if (! $tieneProgramacion) {
            throw ValidationException::withMessages(['personal_id' => 'La persona no tiene programación para este día/turno.']);
        }
    }

    public function resumen(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'personal_id' => ['required', 'exists:personal,id'],
            'fecha' => ['required', 'date'],
            'hora_marcado' => ['nullable', 'date_format:H:i'],
            'turno_id' => ['nullable', 'exists:turnos,id'],
            'tipo' => ['nullable', Rule::in([Asistencia::TIPO_ENTRADA, Asistencia::TIPO_SALIDA])],
        ]);

        $persona = Personal::with('funcion')->findOrFail($datos['personal_id']);
        $hora = isset($datos['hora_marcado']) ? $datos['hora_marcado'].':00' : null;

        $marcasDelDia = $this->marcasDelDia($persona->id, $datos['fecha']);
        $tipo = $datos['tipo'] ?? $this->tipoSiguiente($marcasDelDia);
        $turno = $this->turnoDeLaMarca($datos, $tipo, $marcasDelDia, $hora);

        $registros = $marcasDelDia->sortBy('hora_marcado')
            ->map(fn (Asistencia $asistencia) => [
                'hora' => $asistencia->hora_marcado ? substr($asistencia->hora_marcado, 0, 5) : '—',
                'tipo' => $asistencia->tipo ? ucfirst($asistencia->tipo) : '—',
                'estado' => ucfirst($asistencia->estado),
            ])
            ->values();

        return response()->json([
            'nombre' => $persona->nombre_completo,
            'dni' => $persona->dni,
            'email' => $persona->email,
            'telefono' => $persona->telefono ?? 'No registrado',
            'funcion' => $persona->funcion->nombre,
            'registros' => $registros,
            'turno' => $turno?->nombre ?? '—',
            'turnoId' => $turno?->id,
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
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'hora_marcado' => ['nullable', 'required_if:estado,presente', 'date_format:H:i'],
            'estado' => ['required', Rule::in(Asistencia::ESTADOS_MANUALES)],
            'notas' => ['nullable', 'string', 'max:500'],
            'turno_id' => ['nullable', 'exists:turnos,id'],
            'tipo' => ['nullable', Rule::in([Asistencia::TIPO_ENTRADA, Asistencia::TIPO_SALIDA])],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function mensajesDeValidacion(): array
    {
        return [
            'fecha.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
        ];
    }
}
