<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Personal;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ContratoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $contratos = Contrato::with('personal.funcion')->latest('fecha_inicio')->paginate(10);
        $personal = Personal::ordenado()->get();

        return view('panel.personal.contratos.Index', ['contratos' => $contratos, 'personal' => $personal]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'personal_id' => ['required', 'exists:personal,id'],
            'tipo' => ['required', Rule::in(Contrato::TIPOS)],
            'fecha_inicio' => ['required', 'date'],
            'fecha_termino' => $this->reglaDeTermino($request),
            'salario' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'periodo_prueba_meses' => ['nullable', 'integer', 'min:1', 'max:6'],
        ]);
        $datos = $this->sinFechaDeTerminoSiNoEsTemporal($datos);
        $datos['activo'] = $request->boolean('activo');
        $this->validarPeriodo($datos['personal_id'], $datos['tipo'], $datos['fecha_inicio'], $datos['fecha_termino'] ?? null);

        Contrato::create($datos);

        return redirect()->route('panel.personal.contratos.index')->with('exito', 'Contrato registrado correctamente.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Contrato $contrato): RedirectResponse
    {
        $datos = $request->validate([
            'tipo' => ['required', Rule::in(Contrato::TIPOS)],
            'fecha_inicio' => ['required', 'date'],
            'fecha_termino' => $this->reglaDeTermino($request),
            'salario' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'periodo_prueba_meses' => ['nullable', 'integer', 'min:1', 'max:6'],
        ]);
        $datos = $this->sinFechaDeTerminoSiNoEsTemporal($datos);
        $datos['activo'] = $request->boolean('activo');
        $this->validarPeriodo($contrato->personal_id, $datos['tipo'], $datos['fecha_inicio'], $datos['fecha_termino'] ?? null, $contrato);

        $contrato->update($datos);

        return redirect()->route('panel.personal.contratos.index')->with('exito', 'Contrato actualizado correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Contrato $contrato): RedirectResponse
    {
        $contrato->delete();

        return redirect()->route('panel.personal.contratos.index')->with('exito', 'Contrato eliminado correctamente.');
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function sinFechaDeTerminoSiNoEsTemporal(array $datos): array
    {
        if ($datos['tipo'] !== Contrato::TIPO_EVENTUAL) {
            $datos['fecha_termino'] = null;
        }

        return $datos;
    }

    private function validarPeriodo(int $personalId, string $tipo, string $inicio, ?string $termino, ?Contrato $contrato = null): void
    {
        $otrosContratos = Contrato::where('personal_id', $personalId)->where('activo', true)
            ->when($contrato, fn ($consulta) => $consulta->whereKeyNot($contrato->id));

        if ((clone $otrosContratos)->seSolapaCon($inicio, $termino)->exists()) {
            throw ValidationException::withMessages([
                'fecha_inicio' => 'La persona ya tiene un contrato vigente en esas fechas.',
            ]);
        }

        $eventualReciente = $tipo === Contrato::TIPO_EVENTUAL
            ? (clone $otrosContratos)->eventualTerminadoAntesDe($inicio)->orderByDesc('fecha_termino')->first()
            : null;

        if ($eventualReciente) {
            $puedeContratarDesde = $eventualReciente->fecha_termino->addMonths(Contrato::MESES_DE_ESPERA_TRAS_EVENTUAL)->format('d/m/Y');

            throw ValidationException::withMessages([
                'fecha_inicio' => "Su contrato eventual terminó el {$eventualReciente->fecha_termino->format('d/m/Y')}. Puede volver a contratarse desde el {$puedeContratarDesde}.",
            ]);
        }
    }

    public function cambiarEstado(Request $request, Contrato $contrato): RedirectResponse|JsonResponse
    {
        $contrato->update(['activo' => ! $contrato->activo]);

        if ($request->wantsJson()) {
            return response()->json(['activo' => $contrato->activo]);
        }

        return back()->with('exito', $contrato->activo ? 'Contrato activado correctamente.' : 'Contrato desactivado correctamente.');
    }

    /**
     * @return array<int, mixed>
     */
    private function reglaDeTermino(Request $request): array
    {
        $esEventual = $request->input('tipo') === Contrato::TIPO_EVENTUAL;
        $meses = Contrato::MESES_MAXIMOS_EVENTUAL;

        return [
            'nullable',
            'date',
            'after_or_equal:fecha_inicio',
            Rule::requiredIf($esEventual),
            function (string $atributo, mixed $termino, Closure $fallar) use ($request, $esEventual, $meses) {
                $inicio = strtotime((string) $request->input('fecha_inicio'));

                if ($esEventual && $inicio && strtotime((string) $termino) > strtotime("+{$meses} months", $inicio)) {
                    $fallar("Un contrato eventual dura como máximo {$meses} meses.");
                }
            },
        ];
    }
}
