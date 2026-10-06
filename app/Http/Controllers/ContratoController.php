<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Personal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ContratoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $contratos = Contrato::with('personal.funcion')->latest('fecha_inicio')->latest('id')->paginate(10);
        $personal = Personal::ordenado()->get();

        return view('panel.personal.contratos.Index', [
            'contratos' => $contratos,
            'personal' => $personal,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'personal_id' => ['required', 'exists:personal,id'],
            'tipo' => ['required', Rule::in(Contrato::TIPOS)],
            'fecha_inicio' => ['required', 'date_format:Y-m-d'],
            'fecha_termino' => ['nullable', 'required_if:tipo,'.Contrato::TIPO_EVENTUAL, 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'salario' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'periodo_prueba_meses' => ['nullable', 'integer', 'min:1', 'max:6'],
        ]);
        $datos = $this->sinFechaDeTerminoSiNoEsTemporal($datos);
        $datos['activo'] = $request->boolean('activo');
        $this->validarPeriodo($datos['personal_id'], $datos['tipo'], $datos['fecha_inicio'], $datos['fecha_termino']);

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
            'fecha_inicio' => ['required', 'date_format:Y-m-d'],
            'fecha_termino' => ['nullable', 'required_if:tipo,'.Contrato::TIPO_EVENTUAL, 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'salario' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'periodo_prueba_meses' => ['nullable', 'integer', 'min:1', 'max:6'],
        ]);
        $datos['activo'] = $request->boolean('activo');
        $this->validarPeriodo($contrato->personal_id, $datos['tipo'], $datos['fecha_inicio'], $datos['fecha_termino'] ?? null, $contrato->id);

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

    public function cambiarEstado(Request $request, Contrato $contrato): RedirectResponse|JsonResponse
    {
        // Al activarlo vuelve a contar, así que no debe cruzarse con otro contrato activo.
        if (! $contrato->activo) {
            $this->validarPeriodo($contrato->personal_id, $contrato->tipo, $contrato->fecha_inicio->toDateString(), $contrato->fecha_termino?->toDateString(), $contrato->id);
        }

        $contrato->update(['activo' => ! $contrato->activo]);

        if ($request->wantsJson()) {
            return response()->json(['activo' => $contrato->activo]);
        }

        return back()->with('exito', $contrato->activo ? 'Contrato activado correctamente.' : 'Contrato desactivado correctamente.');
    }

    /**
     * Al crear, un contrato nombrado o permanente es indefinido: no lleva fecha de término.
     * Al editar sí se le puede poner, para registrar cuándo la persona dejó de trabajar.
     *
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

    /**
     * Revisa las fechas contra los demás contratos activos de la persona.
     * Las fechas son texto "Y-m-d", así que se pueden comparar directamente con < y >.
     */
    private function validarPeriodo(int $personalId, string $tipo, string $inicio, ?string $termino, ?int $contratoId = null): void
    {
        if ($tipo === Contrato::TIPO_EVENTUAL) {
            // le suma a tu fecha actual 3 meses asi de simple
            $maximo = Carbon::parse($inicio)->addMonthsNoOverflow(Contrato::MESES_MAXIMOS_EVENTUAL);

            if ($termino > $maximo->toDateString()) {
                throw ValidationException::withMessages([
                    'fecha_termino' => 'Un contrato temporal dura como máximo '.Contrato::MESES_MAXIMOS_EVENTUAL.' meses: hasta el '.$maximo->format('d/m/Y').'.',
                ]);
            }
        }

        $consulta = Contrato::where('personal_id', $personalId)->where('activo', true);

        if ($contratoId) {
            $consulta->where('id', '!=', $contratoId);
        }

        foreach ($consulta->get() as $otro) {
            $otroInicio = $otro->fecha_inicio->toDateString();
            $otroTermino = $otro->fecha_termino?->toDateString();

            // Dos periodos se cruzan si cada uno empieza antes de que el otro termine.
            $empiezaAntes = $termino === null || $otroInicio <= $termino;
            $terminaDespues = $otroTermino === null || $otroTermino >= $inicio;

            if ($empiezaAntes && $terminaDespues) {
                throw ValidationException::withMessages([
                    'fecha_inicio' => 'Se cruza con su contrato '.Contrato::etiquetaTipo($otro->tipo)
                        .' del '.$otro->fecha_inicio->format('d/m/Y')
                        .' al '.($otro->fecha_termino?->format('d/m/Y') ?? 'indefinido').'.',
                ]);
            }

            // Tras un contrato temporal hay que esperar unos meses para firmar otro temporal.
            if ($tipo === Contrato::TIPO_EVENTUAL && $otro->tipo === Contrato::TIPO_EVENTUAL && $otroTermino !== null && $otroTermino < $inicio) {
                $puedeDesde = $otro->fecha_termino->copy()->addMonthsNoOverflow(Contrato::MESES_DE_ESPERA_TRAS_EVENTUAL);

                if ($inicio < $puedeDesde->toDateString()) {
                    throw ValidationException::withMessages([
                        'fecha_inicio' => 'Su contrato temporal terminó el '.$otro->fecha_termino->format('d/m/Y')
                            .'. Puede volver a contratarse desde el '.$puedeDesde->format('d/m/Y').'.',
                    ]);
                }
            }
        }
    }
}
