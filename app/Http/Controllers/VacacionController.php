<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\Contrato;
use App\Models\Personal;
use App\Models\Vacacion;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VacacionController extends Controller
{
    use RespondeTabla;

    /**
     * Listado para DataTables: la página carga vacía y la tabla pide los datos en JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'data' => Vacacion::with('personal')->orderByDesc('anio')->orderByDesc('id')->get()
                    ->map(fn (Vacacion $vacacion): array => $this->filaParaTabla($vacacion)),
                'usoAnual' => $this->usoAnual(),
            ]);
        }

        // Al crear solo se ofrece personal con derecho a vacaciones; al editar, la persona de cada fila
        // debe seguir apareciendo aunque su contrato haya cambiado.
        $personal = Personal::where(function ($consulta) {
            $consulta->conDerechoAVacaciones()->orWhereIn('id', Vacacion::select('personal_id'));
        })->ordenado()->get();

        return view('panel.personal.vacaciones.Index', [
            'personal' => $personal,
            'usoAnual' => $this->usoAnual(),
        ]);
    }

    /**
     * Días aprobados por persona y año: la pantalla los usa para avisar del saldo mientras se escribe.
     *
     * @return Collection<int|string, Collection<int|string, mixed>>
     */
    private function usoAnual(): Collection
    {
        return Vacacion::aprobadas()
            ->selectRaw('personal_id, anio, SUM(dias_programados) as total')
            ->groupBy('personal_id', 'anio')
            ->get()
            ->groupBy('personal_id')
            ->map(fn ($filas) => $filas->pluck('total', 'anio'));
    }

    /**
     * @return array<string, mixed>
     */
    private function filaParaTabla(Vacacion $vacacion): array
    {
        $periodo = $vacacion->fecha_inicio
            ? $vacacion->fecha_inicio->format('d/m/Y').' - '.$vacacion->fecha_fin->format('d/m/Y')
            : 'Sin fechas';

        return [
            'id' => $vacacion->id,
            'personal_id' => $vacacion->personal_id,
            'personal' => $vacacion->personal->nombre_completo,
            'nombre' => 'las vacaciones '.$vacacion->anio.' de '.$vacacion->personal->nombre_completo,
            'anio' => $vacacion->anio,
            'fecha_inicio' => $vacacion->fecha_inicio?->toDateString(),
            'dias_solicitados' => $vacacion->dias_programados,
            'programados' => $vacacion->dias_programados,
            'pendientes' => $vacacion->dias_pendientes,
            'estado' => $vacacion->estado,
            'estado_texto' => ucfirst($vacacion->estado),
            'notas' => $vacacion->notas,
            'notas_texto' => $vacacion->notas ?? '—',
            'periodo' => $periodo,
            'solicitud' => [
                'mostrar' => $vacacion->fecha_solicitud->format('d/m/Y'),
                'ordenar' => $vacacion->fecha_solicitud->getTimestamp(),
            ],
            'solicitud_texto' => $vacacion->fecha_solicitud->format('d/m/Y'),
            'actualizar_url' => route('panel.personal.vacaciones.update', $vacacion),
            'eliminar_url' => route('panel.personal.vacaciones.destroy', $vacacion),
            'aprobar_url' => route('panel.personal.vacaciones.aprobar', $vacacion),
            'rechazar_url' => route('panel.personal.vacaciones.rechazar', $vacacion),
        ];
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

        Vacacion::create($this->conDias($datos, $datos['personal_id'], null));

        return $this->responderPanel($request, 'Solicitud de vacaciones registrada. Queda pendiente de aprobación.', 'panel.personal.vacaciones.index', 201);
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

        return $this->responderPanel($request, 'Vacaciones actualizadas correctamente.', 'panel.personal.vacaciones.index');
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

            if ($request->expectsJson()) {
                return response()->json(['message' => $mensaje], 422);
            }

            return back()->withErrors(['estado' => $mensaje]);
        }

        $vacacion->update([
            'estado' => Vacacion::ESTADO_APROBADO,
            'dias_pendientes' => Vacacion::MAXIMO_DIAS_POR_ANIO - $usados - $vacacion->dias_programados,
        ]);

        return $this->responderPanel($request, 'Vacaciones aprobadas correctamente.');
    }

    /**
     * Rechaza la solicitud: no resta nada del saldo anual.
     */
    public function rechazar(Request $request, Vacacion $vacacion): RedirectResponse|JsonResponse
    {
        $this->exigirPendiente($vacacion);

        $vacacion->update(['estado' => Vacacion::ESTADO_RECHAZADO]);

        return $this->responderPanel($request, 'Vacaciones rechazadas correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Vacacion $vacacion): RedirectResponse|JsonResponse
    {
        $this->exigirPendiente($vacacion);

        $vacacion->delete();

        return $this->responderPanel($request, 'Vacaciones eliminadas correctamente.', 'panel.personal.vacaciones.index');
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
