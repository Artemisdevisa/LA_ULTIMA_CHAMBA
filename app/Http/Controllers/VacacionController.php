<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeTabla;
use App\Models\Contrato;
use App\Models\Personal;
use App\Models\Recorrido;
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
            $usoAnual = $this->usoAnual();

            return response()->json([
                'data' => Vacacion::with('personal')->orderByDesc('anio')->orderByDesc('id')->get()
                    ->map(fn (Vacacion $vacacion): array => $this->filaParaTabla($vacacion, $usoAnual)),
                'usoAnual' => $usoAnual,
            ]);
        }

        // Al crear solo se ofrece personal activo con derecho a vacaciones; al editar, la persona de cada
        // fila debe seguir apareciendo aunque su contrato o su estado hayan cambiado.
        $personal = Personal::where(function ($consulta) {
            $consulta->where(fn ($conDerecho) => $conDerecho->conDerechoAVacaciones()->where('activo', true))
                ->orWhereIn('id', Vacacion::select('personal_id'));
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
     * El saldo se calcula al mostrarlo (30 menos lo aprobado ese año), así siempre está al día.
     *
     * @param  Collection<int|string, Collection<int|string, mixed>>  $usoAnual
     * @return array<string, mixed>
     */
    private function filaParaTabla(Vacacion $vacacion, Collection $usoAnual): array
    {
        $aprobadosDelAnio = (int) ($usoAnual->get($vacacion->personal_id)?->get($vacacion->anio) ?? 0);

        return [
            'id' => $vacacion->id,
            'personal_id' => $vacacion->personal_id,
            'personal' => $vacacion->personal->nombre_completo,
            'nombre' => 'las vacaciones '.$vacacion->anio.' de '.$vacacion->personal->nombre_completo,
            'anio' => $vacacion->anio,
            'fecha_inicio' => $vacacion->fecha_inicio?->toDateString(),
            'dias_solicitados' => $vacacion->dias_programados,
            'programados' => $vacacion->dias_programados,
            'saldo_anio' => max(Vacacion::MAXIMO_DIAS_POR_ANIO - $aprobadosDelAnio, 0).' de '.Vacacion::MAXIMO_DIAS_POR_ANIO,
            'estado' => $vacacion->estado,
            'estado_texto' => ucfirst($vacacion->estado),
            'notas' => $vacacion->notas,
            'notas_texto' => $vacacion->notas ?? '—',
            'periodo' => $vacacion->fecha_inicio
                ? $vacacion->fecha_inicio->format('d/m/Y').' - '.$vacacion->fecha_fin->format('d/m/Y')
                : 'Sin fechas',
            // A una aprobada se le pueden devolver días mientras no haya terminado
            'se_puede_devolver' => $vacacion->estado === Vacacion::ESTADO_APROBADO && $vacacion->fecha_fin?->gte(today()),
            'fecha_fin' => $vacacion->fecha_fin?->toDateString(),
            'solicitud' => [
                'mostrar' => $vacacion->fecha_solicitud->format('d/m/Y'),
                'ordenar' => $vacacion->fecha_solicitud->getTimestamp(),
            ],
            'solicitud_texto' => $vacacion->fecha_solicitud->format('d/m/Y'),
            'actualizar_url' => route('panel.personal.vacaciones.update', $vacacion),
            'eliminar_url' => route('panel.personal.vacaciones.destroy', $vacacion),
            'aprobar_url' => route('panel.personal.vacaciones.aprobar', $vacacion),
            'rechazar_url' => route('panel.personal.vacaciones.rechazar', $vacacion),
            'devolver_url' => route('panel.personal.vacaciones.devolver', $vacacion),
        ];
    }

    /**
     * Registra la solicitud: queda pendiente de aprobación.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $reglas = [
            'personal_id' => [
                'required',
                Rule::exists('personal', 'id')->where('activo', true)->whereNull('deleted_at'),
                Rule::exists('contratos', 'personal_id')->whereIn('tipo', Contrato::TIPOS_CON_VACACIONES),
            ],
        ] + $this->reglas($request, $request->input('personal_id'));

        $datos = $request->validate($reglas, [
            'personal_id.required' => 'Elige a la persona.',
            'personal_id.exists' => 'La persona debe estar activa y ser personal nombrado o permanente.',
        ] + $this->mensajes());
        $datos['estado'] = Vacacion::ESTADO_PENDIENTE;
        $datos['fecha_solicitud'] = now()->toDateString();

        Vacacion::create($this->conDias($datos, $datos['personal_id'], null));

        return $this->responderPanel($request, 'Solicitud de vacaciones registrada. Queda pendiente de aprobación.', 'panel.personal.vacaciones.index', 201);
    }

    /**
     * Solo mientras esté pendiente: una vez resuelta, la solicitud queda como constancia de lo que se decidió.
     */
    public function update(Request $request, Vacacion $vacacion): RedirectResponse|JsonResponse
    {
        $this->exigirEstado($vacacion, Vacacion::ESTADO_PENDIENTE);

        $datos = $request->validate($this->reglas($request, $vacacion->personal_id, $vacacion), $this->mensajes());

        $vacacion->update($this->conDias($datos, $vacacion->personal_id, $vacacion->id));

        return $this->responderPanel($request, 'Vacaciones actualizadas correctamente.', 'panel.personal.vacaciones.index');
    }

    /**
     * Aprueba la solicitud: recién aquí se resta del saldo anual. Antes se vuelve a revisar todo lo que pudo
     * cambiar desde que se pidió: la persona, su contrato, el saldo y si ya la programaron esos días.
     */
    public function aprobar(Request $request, Vacacion $vacacion): RedirectResponse|JsonResponse
    {
        $this->exigirEstado($vacacion, Vacacion::ESTADO_PENDIENTE);

        $inicio = $vacacion->fecha_inicio->toDateString();
        $fin = $vacacion->fecha_fin->toDateString();
        $usados = $this->diasYaUsados($vacacion->personal_id, $vacacion->anio, $vacacion->id);
        $recorridos = $this->recorridosProgramados($vacacion->personal_id, $inicio, $fin);
        $mensaje = null;

        if (! $vacacion->personal->activo || $vacacion->personal->trashed()) {
            $mensaje = 'No se puede aprobar: la persona está inactiva o eliminada.';
        } elseif (! Personal::whereKey($vacacion->personal_id)->conContratoVigente($inicio, $fin, Contrato::TIPOS_CON_VACACIONES)->exists()) {
            $mensaje = 'No se puede aprobar: el periodo ya no está dentro de un contrato nombrado o permanente vigente.';
        } elseif ($usados + $vacacion->dias_programados > Vacacion::MAXIMO_DIAS_POR_ANIO) {
            $disponibles = max(Vacacion::MAXIMO_DIAS_POR_ANIO - $usados, 0);
            $mensaje = "Ya se aprobaron {$usados} de ".Vacacion::MAXIMO_DIAS_POR_ANIO." días de {$vacacion->anio} para esta persona (quedan {$disponibles}).";
        } elseif ($recorridos->isNotEmpty()) {
            $fechas = $recorridos->take(5)->map(fn (Recorrido $recorrido) => $recorrido->fecha_ejecucion->format('d/m/Y'))->implode(', ');
            $mensaje = "No se puede aprobar: la persona está programada en {$recorridos->count()} recorrido(s) de esas fechas ({$fechas}"
                .($recorridos->count() > 5 ? '…' : '').'). Reasígnala primero en Programación o Cambios.';
        }

        if ($mensaje) {
            return $this->responderPanel($request, $mensaje, null, 422);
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
        $this->exigirEstado($vacacion, Vacacion::ESTADO_PENDIENTE);

        $vacacion->update(['estado' => Vacacion::ESTADO_RECHAZADO]);

        return $this->responderPanel($request, 'Vacaciones rechazadas correctamente.');
    }

    /**
     * La persona vuelve a trabajar antes de terminar (o sin llegar a empezar) sus vacaciones aprobadas: se
     * devuelven al saldo los días desde la fecha de retorno hasta el fin. Lo ya disfrutado sigue contando.
     * - Retorno el primer día o antes de empezar: se anulan completas y el periodo queda libre.
     * - Retorno a mitad: se acortan hasta el día anterior al retorno.
     * La fecha de retorno va de hoy (un día pasado ya se tomó) al último día de vacaciones.
     */
    public function devolverDias(Request $request, Vacacion $vacacion): RedirectResponse|JsonResponse
    {
        $this->exigirEstado($vacacion, Vacacion::ESTADO_APROBADO);

        if ($vacacion->fecha_fin->lt(today())) {
            return $this->responderPanel($request, 'Estas vacaciones ya terminaron: no hay días que devolver.', null, 422);
        }

        $datos = $request->validate([
            'fecha_retorno' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.$vacacion->fecha_fin->toDateString()],
            'motivo' => ['required', 'string', 'min:3', 'max:200'],
        ], [
            'fecha_retorno.required' => 'Indica la fecha en que vuelve a trabajar.',
            'fecha_retorno.after_or_equal' => 'La fecha de retorno no puede ser anterior a hoy: los días que ya pasaron se tomaron.',
            'fecha_retorno.before_or_equal' => 'La fecha de retorno debe ser como máximo el último día de vacaciones ('.$vacacion->fecha_fin->format('d/m/Y').').',
            'motivo.required' => 'Indica el motivo.',
            'motivo.min' => 'El motivo debe tener al menos 3 caracteres.',
            'motivo.max' => 'El motivo no puede pasar de 200 caracteres.',
        ]);

        $retorno = Carbon::parse($datos['fecha_retorno'])->startOfDay();
        $diasDevueltos = (int) $retorno->diffInDays($vacacion->fecha_fin) + 1;
        $anularCompletas = $retorno->lte($vacacion->fecha_inicio);
        $constancia = ($anularCompletas
            ? 'Anuladas el '.today()->format('d/m/Y').' (no llegó a tomarlas): se devolvieron '.$vacacion->dias_programados
            : 'Retornó el '.$retorno->format('d/m/Y').': se devolvieron '.$diasDevueltos).' días. Motivo: '.$datos['motivo'].'.';
        $notas = trim(($vacacion->notas ? $vacacion->notas."\n" : '').$constancia);

        if ($anularCompletas) {
            $vacacion->update(['estado' => Vacacion::ESTADO_ANULADO, 'notas' => $notas]);

            return $this->responderPanel($request, "Vacaciones anuladas: los {$vacacion->dias_programados} días vuelven al saldo del año.");
        }

        $vacacion->update([
            'fecha_fin' => $retorno->copy()->subDay()->toDateString(),
            'dias_programados' => $vacacion->dias_programados - $diasDevueltos,
            'notas' => $notas,
        ]);

        return $this->responderPanel($request, "Se devolvieron {$diasDevueltos} días al saldo. Las vacaciones quedan del {$vacacion->fecha_inicio->format('d/m/Y')} al {$vacacion->fecha_fin->format('d/m/Y')}.");
    }

    public function destroy(Request $request, Vacacion $vacacion): RedirectResponse|JsonResponse
    {
        $this->exigirEstado($vacacion, Vacacion::ESTADO_PENDIENTE);

        $vacacion->delete();

        return $this->responderPanel($request, 'Vacaciones eliminadas correctamente.', 'panel.personal.vacaciones.index');
    }

    private function exigirEstado(Vacacion $vacacion, string $estado): void
    {
        if ($vacacion->estado !== $estado) {
            abort(409, 'Esta solicitud está '.$vacacion->estado.' y no se puede hacer eso.');
        }
    }

    /**
     * Días en que la persona ya está asignada (como conductor o ayudante) en un recorrido que aún no se hizo.
     *
     * @return Collection<int, Recorrido>
     */
    private function recorridosProgramados(int $personalId, string $inicio, string $fin): Collection
    {
        return Recorrido::where('estado', 'pendiente')
            ->whereBetween('fecha_ejecucion', [$inicio, $fin])
            ->where(fn ($consulta) => $consulta->where('conductor_id', $personalId)
                ->orWhereHas('ayudantes', fn ($ayudantes) => $ayudantes->whereKey($personalId)))
            ->orderBy('fecha_ejecucion')
            ->get();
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
        unset($datos['dias_solicitados'], $datos['personal_id']);

        $usadosAntes = $this->diasYaUsados($personalId, $datos['anio'], $ignorarId);

        return $datos + [
            'personal_id' => $personalId,
            'fecha_fin' => Carbon::parse($datos['fecha_inicio'])->addDays($dias - 1)->toDateString(),
            'dias_programados' => $dias,
            'dias_pendientes' => max(0, Vacacion::MAXIMO_DIAS_POR_ANIO - $usadosAntes - $dias),
        ];
    }

    /**
     * Suma los días ya aprobados para esa persona en ese año, sin contar el periodo que se está editando.
     * Las solicitudes pendientes, rechazadas o anuladas no descuentan del saldo.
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
     * Reglas del año, las fechas, los días y las notas. Las vacaciones son de este año o del próximo,
     * empiezan desde hoy y terminan dentro del mismo año (si cruzan a enero, la parte de enero es otra
     * solicitud del año siguiente).
     *
     * @return array<string, array<int, mixed>>
     */
    private function reglas(Request $request, mixed $personalId, ?Vacacion $vacacion = null): array
    {
        $maximo = Vacacion::MAXIMO_DIAS_POR_ANIO;
        $anio = (int) $request->input('anio');

        return [
            'anio' => ['required', 'integer', 'min:'.now()->year, 'max:'.(now()->year + 1)],
            'fecha_inicio' => ['required', 'date', 'after_or_equal:today', "after_or_equal:{$anio}-01-01", "before_or_equal:{$anio}-12-31"],
            'dias_solicitados' => [
                'required',
                'integer',
                'min:1',
                'max:'.$maximo,
                function (string $atributo, mixed $valor, Closure $fallar) use ($request, $personalId, $anio, $maximo, $vacacion) {
                    $inicio = $request->input('fecha_inicio');

                    // Sin persona válida o sin fecha ya hay otro error: no se repite aquí
                    if (! strtotime((string) $inicio) || $inicio < today()->toDateString() || ! Personal::whereKey($personalId)->exists()) {
                        return;
                    }

                    $fin = Carbon::parse($inicio)->addDays(((int) $valor) - 1)->toDateString();

                    if ($fin > "{$anio}-12-31") {
                        $fallar('Las vacaciones terminarían el '.Carbon::parse($fin)->format('d/m/Y').": deben terminar dentro de {$anio}. Registra los días de enero como otra solicitud del año siguiente.");

                        return;
                    }

                    $usados = $this->diasYaUsados($personalId, $anio, $vacacion?->id);

                    if ($usados + $valor > $maximo) {
                        $disponibles = max($maximo - $usados, 0);
                        $fallar("Ya se aprobaron {$usados} de {$maximo} días de {$anio} para esta persona (quedan {$disponibles}). Ese saldo recién se renueva el próximo año.");
                    }

                    if (! Personal::whereKey($personalId)->conContratoVigente($inicio, $fin, Contrato::TIPOS_CON_VACACIONES)->exists()) {
                        $fallar('Las vacaciones deben estar dentro del periodo de un contrato nombrado o permanente de la persona.');
                    }

                    // Una rechazada o anulada libera el periodo; una pendiente o aprobada no se puede repetir.
                    $seCruza = Vacacion::where('personal_id', $personalId)
                        ->whereNotIn('estado', [Vacacion::ESTADO_RECHAZADO, Vacacion::ESTADO_ANULADO])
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

    /**
     * Mensajes en español de las reglas de reglas().
     *
     * @return array<string, string>
     */
    private function mensajes(): array
    {
        return [
            'anio.required' => 'Indica el año.',
            'anio.min' => 'El año debe ser el actual o el siguiente.',
            'anio.max' => 'El año debe ser el actual o el siguiente.',
            'fecha_inicio.required' => 'Indica la fecha de inicio.',
            'fecha_inicio.after_or_equal' => 'La fecha de inicio debe ser desde hoy y dentro del año elegido.',
            'fecha_inicio.before_or_equal' => 'La fecha de inicio debe estar dentro del año elegido.',
            'dias_solicitados.required' => 'Indica los días solicitados.',
            'dias_solicitados.min' => 'Solicita al menos 1 día.',
            'dias_solicitados.max' => 'No se pueden solicitar más de '.Vacacion::MAXIMO_DIAS_POR_ANIO.' días.',
            'notas.max' => 'Las notas no pueden pasar de 500 caracteres.',
        ];
    }
}
