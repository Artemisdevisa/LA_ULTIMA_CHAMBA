<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\Contrato;
use App\Models\Personal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ContratoController extends Controller
{
    use RespondeTabla;

    /**
     * Listado para DataTables: la página carga vacía y la tabla pide los datos en JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['data' => Contrato::with('personal.funcion')->latest('fecha_inicio')->latest('id')->get()->map(fn (Contrato $contrato): array => [
                'id' => $contrato->id,
                'personal_id' => $contrato->personal_id,
                'nombre' => 'el contrato '.Contrato::etiquetaTipo($contrato->tipo).' de '.$contrato->personal->nombre_completo,
                'dni' => $contrato->personal->dni,
                'empleado' => $contrato->personal->nombre_completo,
                'funcion' => $contrato->personal->funcion->nombre,
                'tipo' => $contrato->tipo,
                'tipo_texto' => Contrato::etiquetaTipo($contrato->tipo),
                'fecha_inicio' => $contrato->fecha_inicio->toDateString(),
                'fecha_termino' => $contrato->fecha_termino?->toDateString(),
                'inicio' => ['mostrar' => $contrato->fecha_inicio->format('d/m/Y'), 'ordenar' => $contrato->fecha_inicio->getTimestamp()],
                'termino' => ['mostrar' => $contrato->fecha_termino?->format('d/m/Y') ?? '—', 'ordenar' => $contrato->fecha_termino?->getTimestamp() ?? PHP_INT_MAX],
                'salario' => $contrato->salario,
                'salario_texto' => $contrato->salario !== null ? 'S/ '.number_format($contrato->salario, 2) : '—',
                'periodo_prueba_meses' => $contrato->periodo_prueba_meses,
                'periodo' => $contrato->periodo_prueba_meses ? $contrato->periodo_prueba_meses.' meses' : '—',
                'estado' => $contrato->activo,
                'activo' => $contrato->activo,
                'actualizar_url' => route('panel.personal.contratos.update', $contrato),
                'eliminar_url' => route('panel.personal.contratos.destroy', $contrato),
                'estado_url' => route('panel.personal.contratos.estado', $contrato),
            ])]);
        }

        return view('panel.personal.contratos.Index', [
            'personal' => Personal::ordenado()->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'personal_id' => ['required', 'exists:personal,id'],
            'tipo' => ['required', Rule::in(Contrato::TIPOS)],
            'fecha_inicio' => ['required', 'date_format:Y-m-d'],
            'fecha_termino' => ['nullable', 'required_if:tipo,'.Contrato::TIPO_EVENTUAL, 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'salario' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'periodo_prueba_meses' => ['nullable', 'integer', 'min:1', 'max:6'],
        ]);
        $datos = $this->sinFechaDeTerminoSiNoEsTemporal($datos);
        // El estado se cambia desde la fila del listado; un contrato nuevo empieza activo
        $datos['activo'] = $request->has('activo') ? $request->boolean('activo') : true;
        $this->validarPeriodo($datos['personal_id'], $datos['tipo'], $datos['fecha_inicio'], $datos['fecha_termino'], $datos['activo']);

        Contrato::create($datos);

        return $this->responderPanel($request, 'Contrato registrado correctamente.', 'panel.personal.contratos.index', 201);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Contrato $contrato): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'tipo' => ['required', Rule::in(Contrato::TIPOS)],
            'fecha_inicio' => ['required', 'date_format:Y-m-d'],
            'fecha_termino' => ['nullable', 'required_if:tipo,'.Contrato::TIPO_EVENTUAL, 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'salario' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'periodo_prueba_meses' => ['nullable', 'integer', 'min:1', 'max:6'],
        ]);
        // Editar no cambia el estado (eso se hace con el botón de la fila)
        $datos['activo'] = $request->has('activo') ? $request->boolean('activo') : (bool) $contrato->activo;
        $this->exigirSinFechaAlPasarDeTemporalAIndefinido($contrato, $datos);
        $this->validarPeriodo($contrato->personal_id, $datos['tipo'], $datos['fecha_inicio'], $datos['fecha_termino'] ?? null, $datos['activo'], $contrato->id);

        $contrato->update($datos);

        return $this->responderPanel($request, 'Contrato actualizado correctamente.', 'panel.personal.contratos.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Contrato $contrato): RedirectResponse|JsonResponse
    {
        $contrato->delete();

        return $this->responderPanel($request, 'Contrato eliminado correctamente.', 'panel.personal.contratos.index');
    }

    public function cambiarEstado(Request $request, Contrato $contrato): RedirectResponse|JsonResponse
    {
        // Al activarlo vuelve a contar, así que se valida como si se acabara de guardar activo.
        $this->validarPeriodo($contrato->personal_id, $contrato->tipo, $contrato->fecha_inicio->toDateString(), $contrato->fecha_termino?->toDateString(), ! $contrato->activo, $contrato->id);

        $contrato->update(['activo' => ! $contrato->activo]);

        $mensaje = $contrato->activo ? 'Contrato activado correctamente.' : 'Contrato desactivado correctamente.';

        return $request->expectsJson()
            ? response()->json(['message' => $mensaje, 'activo' => $contrato->activo])
            : $this->responderPanel($request, $mensaje);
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
