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
        $this->validarPeriodo($datos['personal_id'], $datos['tipo'], $datos['fecha_inicio'], $datos['fecha_termino'], $datos['activo']);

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
        $this->exigirSinFechaAlPasarDeTemporalAIndefinido($contrato, $datos);
        $this->validarPeriodo($contrato->personal_id, $datos['tipo'], $datos['fecha_inicio'], $datos['fecha_termino'] ?? null, $datos['activo'], $contrato->id);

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
        // Al activarlo vuelve a contar, así que se valida como si se acabara de guardar activo.
        $this->validarPeriodo($contrato->personal_id, $contrato->tipo, $contrato->fecha_inicio->toDateString(), $contrato->fecha_termino?->toDateString(), ! $contrato->activo, $contrato->id);

        $contrato->update(['activo' => ! $contrato->activo]);

        if ($request->wantsJson()) {
            return response()->json(['activo' => $contrato->activo]);
        }

        return back()->with('exito', $contrato->activo ? 'Contrato activado correctamente.' : 'Contrato desactivado correctamente.');
    }

    /**
     * Un contrato temporal que pasa a nombrado o permanente es indefinido: no puede conservar la fecha de
     * término del temporal, porque al vencer dejaría a la persona sin contrato vigente sin que nadie lo note.
     * (A un contrato que ya era nombrado o permanente sí se le puede poner fecha, cuando la persona se va.)
     *
     * @param  array<string, mixed>  $datos
     */
    private function exigirSinFechaAlPasarDeTemporalAIndefinido(Contrato $contrato, array $datos): void
    {
        $pasaDeTemporalAIndefinido = $contrato->tipo === Contrato::TIPO_EVENTUAL && $datos['tipo'] !== Contrato::TIPO_EVENTUAL;

        if ($pasaDeTemporalAIndefinido && ! empty($datos['fecha_termino'])) {
            throw ValidationException::withMessages([
                'fecha_termino' => 'Al pasar de temporal a '.Contrato::etiquetaTipo($datos['tipo']).' el contrato es indefinido: quita la fecha de término.',
            ]);
        }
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
    /**
     * Orden de las revisiones (la primera que falla corta el proceso):
     *  1. Activo: si el contrato no está activo, no se revisa nada.
     *  2. Espera de 2 meses tras un temporal anterior (solo temporales).
     *  3. Duración máxima de 3 meses (solo temporales).
     *  4. Cruce de fechas con otros contratos activos.
     */
    private function validarPeriodo(int $personalId, string $tipo, string $inicio, ?string $termino, bool $activo, ?int $contratoId = null): void
    {
        // Un contrato inactivo no cuenta para nadie: no hay nada que validar contra los demás.
        if (! $activo) {
            return;
        }

        $consulta = Contrato::where('personal_id', $personalId)->where('activo', true);

        if ($contratoId) {
            $consulta->where('id', '!=', $contratoId);
        }

        $otros = $consulta->get();

        // Tras un contrato temporal hay que esperar unos meses para firmar otro temporal.
        if ($tipo === Contrato::TIPO_EVENTUAL) {
            foreach ($otros->where('tipo', Contrato::TIPO_EVENTUAL)->whereNotNull('fecha_termino') as $otro) {
                if ($otro->fecha_termino->toDateString() >= $inicio) {
                    continue;
                }

                $puedeDesde = $otro->fecha_termino->copy()->addMonthsNoOverflow(Contrato::MESES_DE_ESPERA_TRAS_EVENTUAL);

                if ($inicio < $puedeDesde->toDateString()) {
                    throw ValidationException::withMessages([
                        'fecha_inicio' => 'Su contrato temporal terminó el '.$otro->fecha_termino->format('d/m/Y')
                            .'. Puede volver a contratarse desde el '.$puedeDesde->format('d/m/Y').'.',
                    ]);
                }
            }
        }

        // Un temporal no puede durar más de lo permitido.
        if ($tipo === Contrato::TIPO_EVENTUAL) {
            $maximo = Carbon::parse($inicio)->addMonthsNoOverflow(Contrato::MESES_MAXIMOS_EVENTUAL);

            if ($termino > $maximo->toDateString()) {
                throw ValidationException::withMessages([
                    'fecha_termino' => 'Un contrato temporal dura como máximo '.Contrato::MESES_MAXIMOS_EVENTUAL.' meses: hasta el '.$maximo->format('d/m/Y').'.',
                ]);
            }
        }

        // Por último, no puede cruzarse con otro contrato activo.
        foreach ($otros as $otro) {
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
        }
    }
}
