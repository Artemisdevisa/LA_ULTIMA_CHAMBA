<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Personal;
use App\Models\Vacacion;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VacacionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q'));

        $vacaciones = Vacacion::with('personal')
            ->when($busqueda !== '', fn ($consulta) => $consulta->whereHas('personal', fn ($p) => $p->buscar($busqueda)))
            ->orderByDesc('anio')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return view('panel.personal.vacaciones._tabla', ['vacaciones' => $vacaciones]);
        }

        // Al crear solo se ofrece personal con derecho a vacaciones; al editar, la persona de cada fila
        // debe seguir apareciendo aunque su contrato haya cambiado.
        $personal = Personal::where(function ($consulta) use ($vacaciones) {
            $consulta->conDerechoAVacaciones()->orWhereIn('id', $vacaciones->pluck('personal_id'));
        })->ordenado()->get();

        $usoAnual = Vacacion::aprobadas()
            ->selectRaw('personal_id, anio, SUM(dias_programados) as total')
            ->groupBy('personal_id', 'anio')
            ->get()
            ->groupBy('personal_id')
            ->map(fn ($filas) => $filas->pluck('total', 'anio'));

        return view('panel.personal.vacaciones.Index', [
            'vacaciones' => $vacaciones,
            'personal' => $personal,
            'usoAnual' => $usoAnual,
            'busqueda' => $busqueda,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $reglas = $this->reglas($request, $request->input('personal_id')) + [
            'personal_id' => [
                'required',
                Rule::exists('contratos', 'personal_id')->whereIn('tipo', Contrato::TIPOS_CON_VACACIONES),
            ],
        ];

        $datos = $request->validate($reglas);
        $datos['estado'] = Vacacion::ESTADO_PENDIENTE;
        $datos['fecha_solicitud'] = now()->toDateString();

        $vacacion = Vacacion::create($this->conDias($datos, $datos['personal_id'], null));

        if ($request->wantsJson()) {
            return response()->json([
                'mensaje' => 'Vacaciones registradas correctamente.',
                'vacacion' => $vacacion,
            ], 201);
        }

        return redirect()->route('panel.personal.vacaciones.index')->with('exito', 'Solicitud de vacaciones registrada. Queda pendiente de aprobación.');
    }

    /**
     * Update the specified resource in storage. Solo mientras esté pendiente: una vez resuelta,
     * la solicitud queda como constancia de lo que se decidió.
     */
    public function update(Request $request, Vacacion $vacacion): RedirectResponse|JsonResponse
    {
        $this->exigirPendiente($vacacion);

        $reglas = $this->reglas($request, $vacacion->personal_id, $vacacion);

        $datos = $request->validate($reglas);

        $vacacion->update($this->conDias($datos, $vacacion->personal_id, $vacacion->id));

        if ($request->wantsJson()) {
            return response()->json([
                'mensaje' => 'Vacaciones actualizadas correctamente.',
                'vacacion' => $vacacion,
            ]);
        }

        return redirect()->route('panel.personal.vacaciones.index')->with('exito', 'Vacaciones actualizadas correctamente.');
    }

    /**
     * Aprueba la solicitud: recién aquí se resta del saldo anual.
     */
    public function aprobar(Request $request, Vacacion $vacacion): RedirectResponse|JsonResponse
    {
        $this->exigirPendiente($vacacion);

        $usados = $this->diasYaUsados($vacacion->personal_id, $vacacion->anio, $vacacion->id);

        if ($usados + $vacacion->dias_programados > Vacacion::MAXIMO_DIAS_POR_ANIO) {
            $disponibles = max(Vacacion::MAXIMO_DIAS_POR_ANIO - $usados, 0);
            $mensaje = "Ya se aprobaron {$usados} de ".Vacacion::MAXIMO_DIAS_POR_ANIO." días de {$vacacion->anio} para esta persona (quedan {$disponibles}).";

            if ($request->wantsJson()) {
                return response()->json(['error' => $mensaje], 422);
            }

            return back()->withErrors(['estado' => $mensaje]);
        }

        $vacacion->update([
            'estado' => Vacacion::ESTADO_APROBADO,
            'dias_pendientes' => Vacacion::MAXIMO_DIAS_POR_ANIO - $usados - $vacacion->dias_programados,
        ]);

        if ($request->wantsJson()) {
            return response()->json(['mensaje' => 'Vacaciones aprobadas correctamente.', 'vacacion' => $vacacion]);
        }

        return back()->with('exito', 'Vacaciones aprobadas correctamente.');
    }

    /**
     * Rechaza la solicitud: no resta nada del saldo anual.
     */
    public function rechazar(Request $request, Vacacion $vacacion): RedirectResponse|JsonResponse
    {
        $this->exigirPendiente($vacacion);

        $vacacion->update(['estado' => Vacacion::ESTADO_RECHAZADO]);

        if ($request->wantsJson()) {
            return response()->json(['mensaje' => 'Vacaciones rechazadas correctamente.', 'vacacion' => $vacacion]);
        }

        return back()->with('exito', 'Vacaciones rechazadas correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Vacacion $vacacion): RedirectResponse|JsonResponse
    {
        $this->exigirPendiente($vacacion);

        $vacacion->delete();

        if ($request->wantsJson()) {
            return response()->json(['mensaje' => 'Vacaciones eliminadas correctamente.']);
        }

        return redirect()->route('panel.personal.vacaciones.index')->with('exito', 'Vacaciones eliminadas correctamente.');
    }

    private function exigirPendiente(Vacacion $vacacion): void
    {
        if ($vacacion->estado !== Vacacion::ESTADO_PENDIENTE) {
            abort(409, 'Esta solicitud ya fue '.$vacacion->estado.' y no se puede modificar.');
        }
    }

    /**
     * La fecha de fin no la escribe nadie: sale de sumarle a la fecha de inicio los días solicitados.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function conDias(array $datos, mixed $personalId, ?int $ignorarId): array
    {
        $dias = $datos['dias_solicitados'];
        unset($datos['dias_solicitados']);

        $usadosAntes = $this->diasYaUsados($personalId, $datos['anio'], $ignorarId);

        return $datos + [
            'fecha_fin' => Carbon::parse($datos['fecha_inicio'])->addDays($dias - 1)->toDateString(),
            'dias_programados' => $dias,
            'dias_pendientes' => max(0, Vacacion::MAXIMO_DIAS_POR_ANIO - $usadosAntes - $dias),
        ];
    }

    /**
     * Suma los días ya aprobados para esa persona en ese año, sin contar el periodo que se está editando.
     * Las solicitudes pendientes o rechazadas no descuentan del saldo.
     */
    private function diasYaUsados(mixed $personalId, mixed $anio, ?int $ignorarId = null): int
    {
        return (int) Vacacion::aprobadas()
            ->where('personal_id', $personalId)
            ->where('anio', $anio)
            ->when($ignorarId, fn ($consulta, $id) => $consulta->where('id', '!=', $id))
            ->sum('dias_programados');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function reglas(Request $request, mixed $personalId, ?Vacacion $vacacion = null): array
    {
        $maximo = Vacacion::MAXIMO_DIAS_POR_ANIO;
        $anio = (int) $request->input('anio');

        return [
            'anio' => ['required', 'integer', 'min:2000', 'max:'.((int) now()->year + 1)],
            'fecha_inicio' => ['required', 'date', "after_or_equal:{$anio}-01-01", "before_or_equal:{$anio}-12-31"],
            'dias_solicitados' => [
                'required',
                'integer',
                'min:1',
                'max:'.$maximo,
                function (string $atributo, mixed $valor, Closure $fallar) use ($request, $personalId, $anio, $maximo, $vacacion) {
                    $inicio = $request->input('fecha_inicio');

                    if (! strtotime((string) $inicio)) {
                        return;
                    }

                    $fin = Carbon::parse($inicio)->addDays(((int) $valor) - 1)->toDateString();
                    $usados = $this->diasYaUsados($personalId, $anio, $vacacion?->id);

                    if ($usados + $valor > $maximo) {
                        $disponibles = max($maximo - $usados, 0);
                        $fallar("Ya se aprobaron {$usados} de {$maximo} días de {$anio} para esta persona (quedan {$disponibles}). Ese saldo recién se renueva el próximo año.");
                    }

                    if (! Personal::whereKey($personalId)->conContratoVigente($inicio, $fin, Contrato::TIPOS_CON_VACACIONES)->exists()) {
                        $fallar('Las vacaciones deben estar dentro del periodo de un contrato nombrado o permanente de la persona.');
                    }

                    // Una solicitud rechazada libera el periodo; una pendiente o aprobada no se puede repetir.
                    $seCruza = Vacacion::where('personal_id', $personalId)
                        ->where('estado', '!=', Vacacion::ESTADO_RECHAZADO)
                        ->when($vacacion, fn ($consulta) => $consulta->where('id', '!=', $vacacion->id))
                        ->where('fecha_inicio', '<=', $fin)
                        ->where('fecha_fin', '>=', $inicio)
                        ->exists();

                    if ($seCruza) {
                        $fallar('Este periodo se cruza con otras vacaciones ya registradas de la misma persona.');
                    }
                },
            ],
            'notas' => ['nullable', 'string', 'max:500'],
        ];
    }
}
