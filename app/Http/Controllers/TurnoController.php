<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\Turno;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TurnoController extends Controller
{
    use RespondeTabla;

    /**
     * Listado para DataTables: la página carga vacía y la tabla pide los datos en JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['data' => Turno::orderBy('hora_inicio')->get()->map(function (Turno $turno): array {
                $inicio = substr($turno->hora_inicio, 0, 5);
                $fin = substr($turno->hora_fin, 0, 5);

                return [
                    'id' => $turno->id,
                    'nombre' => $turno->nombre,
                    'hora_inicio' => $inicio,
                    'hora_fin' => $fin,
                    'horario' => $inicio.' - '.$fin,
                    'descripcion' => $turno->descripcion ?? '',
                    'descripcion_texto' => $turno->descripcion ?? 'Sin descripción',
                    'creado_en' => optional($turno->creado_en)->format('d/m/Y H:i') ?? '—',
                    'actualizado_en' => optional($turno->actualizado_en)->format('d/m/Y H:i') ?? '—',
                    'actualizar_url' => route('panel.turnos.update', $turno),
                    'eliminar_url' => route('panel.turnos.destroy', $turno),
                ];
            })]);
        }

        return view('panel.turnos.Index');
    }

    /**
     * Igual que responderPanel, pero el JSON trae también "mensaje" y "turno" (claves que usaba esta pantalla antes).
     *
     * @param  array<string, mixed>  $extra
     */
    private function responderTurno(Request $request, string $mensaje, ?string $ruta = null, int $estado = 200, array $extra = []): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $mensaje, 'mensaje' => $mensaje, ...$extra], $estado)
            : $this->responderPanel($request, $mensaje, $ruta, $estado);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): RedirectResponse
    {
        return redirect()->route('panel.turnos.index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $request->validate($this->reglas($request));
        $this->validarHorario($datos['hora_inicio'], $datos['hora_fin']);

        $turno = Turno::create($datos);

        return $this->responderTurno($request, 'Turno registrado correctamente.', 'panel.turnos.index', 201, ['turno' => $turno]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Turno $turno): RedirectResponse|JsonResponse
    {
        if ($request->wantsJson()) {
            return response()->json($turno);
        }

        return redirect()->route('panel.turnos.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Turno $turno): RedirectResponse
    {
        return redirect()->route('panel.turnos.index');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Turno $turno): RedirectResponse|JsonResponse
    {
        $datos = $request->validate($this->reglas($request, $turno));
        $this->validarHorario($datos['hora_inicio'], $datos['hora_fin'], $turno);

        $turno->update($datos);

        return $this->responderTurno($request, 'Turno actualizado correctamente.', 'panel.turnos.index', 200, ['turno' => $turno]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Turno $turno): RedirectResponse|JsonResponse
    {
        if ($turno->programaciones()->exists()) {
            return $this->responderTurno($request, 'No se puede eliminar un turno que tiene programaciones asociadas.', null, 422, [
                'error' => 'No se puede eliminar un turno que tiene programaciones asociadas.',
            ]);
        }

        if ($turno->grupos()->exists()) {
            $mensaje = 'No se puede eliminar: lo usa el grupo de personal '.$turno->grupos()->pluck('nombre')->implode(', ').'.';

            return $this->responderTurno($request, $mensaje, null, 422, ['error' => $mensaje]);
        }

        $turno->delete();

        return $this->responderTurno($request, 'Turno eliminado correctamente.', 'panel.turnos.index');
    }

    /**
     * El turno debe durar algo y no pisar el horario de otro turno. Un fin menor que el inicio
     * es válido: el turno cruza la medianoche.
     */
    private function validarHorario(string $inicio, string $fin, ?Turno $turno = null): void
    {
        if (substr($inicio, 0, 5) === substr($fin, 0, 5)) {
            throw ValidationException::withMessages(['hora_fin' => 'La hora de término debe ser distinta de la hora de inicio.']);
        }

        $choque = Turno::query()
            ->when($turno, fn ($consulta) => $consulta->where('id', '!=', $turno->id))
            ->get()
            ->first(fn (Turno $otro) => Turno::seSolapan($inicio, $fin, $otro->hora_inicio, $otro->hora_fin));

        if ($choque) {
            throw ValidationException::withMessages([
                'hora_inicio' => "El horario se cruza con el turno {$choque->nombre} (".substr($choque->hora_inicio, 0, 5).' a '.substr($choque->hora_fin, 0, 5).').',
            ]);
        }
    }

    /**
     * Reglas de validación para crear y actualizar turnos.
     *
     * @return array<string, array<int, mixed>>
     */
    private function reglas(Request $request, ?Turno $turno = null): array
    {
        return [
            'nombre' => [
                'required',
                'string',
                'max:50',
                Rule::unique('turnos', 'nombre')->ignore($turno?->id),
            ],
            'hora_inicio' => [
                'required',
                $this->validadorHora(),
            ],
            'hora_fin' => [
                'required',
                $this->validadorHora(),
            ],
            'descripcion' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * Regla personalizada para validar formato HH:MM o HH:MM:SS.
     */
    private function validadorHora(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $value)) {
                $fail("El campo {$attribute} debe tener un formato de hora válido (HH:MM).");
            }
        };
    }
}
