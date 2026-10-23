<?php

namespace App\Http\Controllers;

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
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q'));

        $turnos = Turno::query()
            ->when($busqueda !== '', fn ($query) => $query->where('nombre', 'like', "%{$busqueda}%"))
            ->orderBy('hora_inicio')
            ->paginate(10)
            ->withQueryString();

        return view('panel.turnos.Index', [
            'turnos' => $turnos,
            'busqueda' => $busqueda,
        ]);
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

        if ($request->wantsJson()) {
            return response()->json([
                'mensaje' => 'Turno registrado correctamente.',
                'turno' => $turno,
            ], 201);
        }

        return redirect()->route('panel.turnos.index')->with('exito', 'Turno registrado correctamente.');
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

        if ($request->wantsJson()) {
            return response()->json([
                'mensaje' => 'Turno actualizado correctamente.',
                'turno' => $turno,
            ]);
        }

        return redirect()->route('panel.turnos.index')->with('exito', 'Turno actualizado correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Turno $turno): RedirectResponse|JsonResponse
    {
        if ($turno->programaciones()->exists()) {
            if ($request->wantsJson()) {
                return response()->json([
                    'error' => 'No se puede eliminar un turno que tiene programaciones asociadas.',
                ], 422);
            }

            return back()->with('error', 'No se puede eliminar un turno que tiene programaciones asociadas.');
        }

        $turno->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'mensaje' => 'Turno eliminado correctamente.',
            ]);
        }

        return redirect()->route('panel.turnos.index')->with('exito', 'Turno eliminado correctamente.');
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
