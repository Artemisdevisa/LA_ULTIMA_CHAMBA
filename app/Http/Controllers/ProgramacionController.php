<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Feriado;
use App\Models\GrupoPersonal;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Turno;
use App\Models\Vacacion;
use App\Models\Vehiculo;
use App\Models\Zona;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProgramacionController extends Controller
{
    /**
     * Listado principal de programaciones y catálogos iniciales.
     */
    public function index(Request $request): View
    {
        [$filtradas, $filtros, $erroresDeFiltro] = $this->programacionesFiltradas($request);
        $busqueda = $filtros['q'];

        $programaciones = $filtradas
            ->with(['vehiculo.modelo', 'conductor', 'ayudantes', 'turno', 'zona'])
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $vehiculos = Vehiculo::where('estado', true)->with('modelo')->orderBy('placa')->get();
        $hoy = now()->toDateString();
        $tiposContratados = Contrato::TIPOS;

        $asignadosEnPantalla = $programaciones->pluck('conductor_id')
            ->merge($programaciones->flatMap(fn ($p) => $p->ayudantes->pluck('id')))
            ->filter();

        // Catálogos filtrados: solo personal con contrato vigente y sin vacaciones hoy
        $conductores = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Conductor'))
            ->where(fn ($q) => $q->conContratoVigente($hoy, null, $tiposContratados)->sinVacacionesEn($hoy)->orWhereIn('id', $asignadosEnPantalla))
            ->ordenado()->get();

        $ayudantes = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Ayudante'))
            ->where(fn ($q) => $q->conContratoVigente($hoy, null, $tiposContratados)->sinVacacionesEn($hoy)->orWhereIn('id', $asignadosEnPantalla))
            ->ordenado()->get();

        $turnos = Turno::orderBy('hora_inicio')->get();
        // Solo grupos activos (más el que ya usa alguna programación de la página, para poder editarla)
        $grupos = GrupoPersonal::with(['ayudantes', 'turno', 'zona', 'vehiculo', 'conductor'])
            ->where(fn ($consulta) => $consulta->where('activo', true)->orWhereIn('id', $programaciones->pluck('grupo_personal_id')->filter()))
            ->orderBy('nombre')
            ->get();
        $zonas = Zona::where('estado', true)->orWhereIn('id', $programaciones->pluck('zona_id'))->orderBy('nombre')->get();

        return view('panel.programaciones.Index', compact(
            'programaciones',
            'vehiculos',
            'conductores',
            'ayudantes',
            'turnos',
            'zonas',
            'grupos',
            'busqueda',
            'filtros',
            'erroresDeFiltro'
        ));
    }

    /**
     * Descarga en CSV (se abre en Excel) todas las programaciones que cumplen los filtros, sin paginar.
     */
    public function exportar(Request $request): StreamedResponse
    {
        [$filtradas] = $this->programacionesFiltradas($request);
        $programaciones = $filtradas->with(['vehiculo', 'conductor', 'ayudantes', 'turno', 'zona'])->latest('id')->get();

        return response()->streamDownload(function () use ($programaciones) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, ['Turno', 'Horario', 'Vehículo', 'Conductor', 'Ayudantes', 'Zona', 'Días', 'Desde', 'Hasta', 'Estado'], ';');

            foreach ($programaciones as $programacion) {
                fputcsv($salida, $this->filaParaExportar($programacion), ';');
            }

            fclose($salida);
        }, 'programaciones-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Vista de impresión (o "Guardar como PDF" desde el navegador) con las programaciones filtradas.
     */
    public function imprimir(Request $request): View
    {
        [$filtradas, $filtros] = $this->programacionesFiltradas($request);

        return view('panel.programaciones.Imprimir', [
            'filas' => $filtradas->with(['vehiculo', 'conductor', 'ayudantes', 'turno', 'zona'])->latest('id')->get()
                ->map(fn (Programacion $programacion) => $this->filaParaExportar($programacion)),
            'filtros' => $filtros,
        ]);
    }

    /**
     * @return list<string>
     */
    private function filaParaExportar(Programacion $programacion): array
    {
        return [
            $programacion->turno?->nombre ?? '—',
            $programacion->turno ? substr($programacion->turno->hora_inicio, 0, 5).' - '.substr($programacion->turno->hora_fin, 0, 5) : '—',
            $programacion->vehiculo?->placa ?? '—',
            $programacion->conductor?->nombre_completo ?? '—',
            $programacion->ayudantes->pluck('nombre_completo')->implode(', ') ?: 'Sin ayudantes',
            $programacion->zona?->nombre ?? '—',
            implode(', ', (array) $programacion->dias_semana),
            $programacion->fecha_inicio->format('d/m/Y'),
            $programacion->fecha_termino->format('d/m/Y'),
            match ($programacion->estado) {
                'finalizada' => 'Finalizada',
                'iniciado' => 'Iniciada',
                default => 'Pendiente',
            },
        ];
    }

    /**
     * Aplica la búsqueda y los filtros (fechas, zona, turno, estado). Un filtro inválido se ignora y se avisa.
     *
     * @return array{0: Builder, 1: array{q: string, desde: ?string, hasta: ?string, zona_id: ?string, turno_id: ?string, estado: ?string}, 2: MessageBag}
     */
    private function programacionesFiltradas(Request $request): array
    {
        $errores = Validator::make($request->query(), [
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'zona_id' => ['nullable', 'integer'],
            'turno_id' => ['nullable', 'integer'],
            'estado' => ['nullable', Rule::in(['pendiente', 'iniciado', 'finalizada'])],
        ], [
            'desde.date' => 'La fecha «desde» no es válida.',
            'hasta.date' => 'La fecha «hasta» no es válida.',
            'hasta.after_or_equal' => 'La fecha «hasta» debe ser igual o posterior a «desde».',
            'zona_id.integer' => 'La zona elegida no es válida.',
            'turno_id.integer' => 'El turno elegido no es válido.',
            'estado.in' => 'El estado elegido no es válido.',
        ])->errors();

        $valor = fn (string $campo): ?string => $errores->has($campo) ? null : ($request->query($campo) ?: null);
        $filtros = [
            'q' => trim((string) $request->query('q')),
            'desde' => $valor('desde'),
            'hasta' => $valor('hasta'),
            'zona_id' => $valor('zona_id'),
            'turno_id' => $valor('turno_id'),
            'estado' => $valor('estado'),
        ];
        $busqueda = $filtros['q'];

        $consulta = Programacion::query()
            ->when($busqueda !== '', function ($query) use ($busqueda) {
                $query->where(function ($grupo) use ($busqueda) {
                    $grupo->whereHas('conductor', function ($q) use ($busqueda) {
                        $q->where('nombres', 'like', "%{$busqueda}%")
                            ->orWhere('apellido_paterno', 'like', "%{$busqueda}%")
                            ->orWhere('apellido_materno', 'like', "%{$busqueda}%")
                            ->orWhere('dni', 'like', "%{$busqueda}%");
                    })->orWhereHas('vehiculo', function ($q) use ($busqueda) {
                        $q->where('placa', 'like', "%{$busqueda}%");
                    })->orWhereHas('turno', function ($q) use ($busqueda) {
                        $q->where('nombre', 'like', "%{$busqueda}%");
                    });
                });
            })
            // Con fechas se muestran las programaciones cuyo período toca ese rango
            ->when($filtros['desde'], fn ($query, $desde) => $query->whereDate('fecha_termino', '>=', $desde))
            ->when($filtros['hasta'], fn ($query, $hasta) => $query->whereDate('fecha_inicio', '<=', $hasta))
            ->when($filtros['zona_id'], fn ($query, $zona) => $query->where('zona_id', $zona))
            ->when($filtros['turno_id'], fn ($query, $turno) => $query->where('turno_id', $turno))
            ->when($filtros['estado'], fn ($query, $estado) => $query->where('estado', $estado));

        return [$consulta, $filtros, $errores];
    }

    /**
     * Endpoint para precargar y filtrar vehículos, personal y turnos por Zona.
     */
    public function getDatosPorZona(Request $request, Zona $zona): JsonResponse
    {
        $desde = $request->query('fecha_inicio', now()->toDateString());
        $hasta = $request->query('fecha_termino', $desde);
        $tiposContratados = Contrato::TIPOS;

        $vehiculos = Vehiculo::where('estado', true)->with('modelo')->orderBy('placa')->get();
        $turnos = Turno::orderBy('hora_inicio')->get();

        // Conductores contratados y sin vacaciones que se superpongan
        $conductores = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Conductor'))
            ->conContratoVigente($desde, $hasta, $tiposContratados)
            ->sinVacacionesEn($desde, $hasta)
            ->ordenado()
            ->get();

        // Ayudantes contratados y sin vacaciones que se superpongan
        $ayudantes = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Ayudante'))
            ->conContratoVigente($desde, $hasta, $tiposContratados)
            ->sinVacacionesEn($desde, $hasta)
            ->ordenado()
            ->get();

        return response()->json([
            'zona' => $zona,
            'vehiculos' => $vehiculos->map(fn ($v) => [
                'id' => $v->id,
                'placa' => $v->placa,
                'modelo' => $v->modelo?->nombre ?? '',
            ]),
            'turnos' => $turnos,
            'conductores' => $conductores->map(fn ($c) => [
                'id' => $c->id,
                'nombre' => $c->nombre_completo,
            ]),
            'ayudantes' => $ayudantes->map(fn ($a) => [
                'id' => $a->id,
                'nombre' => $a->nombre_completo,
            ]),
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('panel.programaciones.index');
    }

    /**
     * Registra una nueva programación con sus ayudantes dinámicos.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);
        $ayudantes = $datos['ayudantes'] ?? [];
        unset($datos['ayudantes']);

        $programacion = Programacion::create($datos);
        $programacion->ayudantes()->sync($ayudantes);

        $resumen = $programacion->resumenParaHistorial();
        $programacion->registrarHistorial(
            'creada',
            $programacion->grupo ? "Creada a partir del grupo «{$programacion->grupo->nombre}»." : 'Creada de forma individual.',
            Programacion::diferencias([], $resumen),
        );

        return redirect()->route('panel.programaciones.index')->with('exito', 'Programación registrada correctamente.');
    }

    public function show(Programacion $programacion): RedirectResponse
    {
        return redirect()->route('panel.programaciones.index');
    }

    public function edit(Programacion $programacion): RedirectResponse
    {
        return redirect()->route('panel.programaciones.index');
    }

    /**
     * Actualiza una programación existente y sincroniza sus ayudantes.
     */
    public function update(Request $request, Programacion $programacion): RedirectResponse
    {
        if ($error = $this->errorSiEstaFinalizada($programacion)) {
            return back()->with('error', $error);
        }

        $datos = $this->validar($request, $programacion);
        $ayudantes = $datos['ayudantes'] ?? [];
        unset($datos['ayudantes']);

        $antes = $programacion->resumenParaHistorial();

        $programacion->update($datos);
        $programacion->ayudantes()->sync($ayudantes);

        $cambios = Programacion::diferencias($antes, $programacion->resumenParaHistorial());

        if ($cambios !== []) {
            $programacion->registrarHistorial('modificada', null, $cambios);
        }

        return redirect()->route('panel.programaciones.index')->with('exito', 'Programación actualizada correctamente.');
    }

    /**
     * Cierra la programación: ya no admite cambios ni recorridos y libera sus recursos.
     */
    public function finalizar(Programacion $programacion): RedirectResponse
    {
        if ($error = $this->errorSiEstaFinalizada($programacion)) {
            return back()->with('error', $error);
        }

        if ($programacion->recorridos()->where('estado', 'en_curso')->exists()) {
            return back()->with('error', 'No se puede finalizar: tiene un recorrido en curso. Complétalo o cancélalo primero.');
        }

        $programacion->update(['estado' => Programacion::ESTADO_FINALIZADA]);
        $programacion->registrarHistorial('finalizada', 'Programación finalizada.');

        return redirect()->route('panel.programaciones.index')->with('exito', 'Programación finalizada correctamente.');
    }

    /**
     * Historial de cambios de la programación, del más reciente al más antiguo.
     */
    public function historial(Programacion $programacion): JsonResponse
    {
        return response()->json($programacion->historial->map(fn ($registro) => [
            'accion' => $registro->accion,
            'detalle' => $registro->detalle,
            'usuario' => $registro->usuario_nombre ?? 'Sistema',
            'fecha' => $registro->created_at->format('d/m/Y H:i'),
            'cambios' => collect($registro->cambios ?? [])->map(fn ($cambio, $campo) => [
                'campo' => $campo,
                'antes' => $cambio['antes'],
                'despues' => $cambio['despues'],
            ])->values(),
        ])->values());
    }

    private function errorSiEstaFinalizada(Programacion $programacion): ?string
    {
        return $programacion->estado === Programacion::ESTADO_FINALIZADA
            ? 'La programación está finalizada y ya no se puede modificar ni eliminar.'
            : null;
    }

    /**
     * "Validar Disponibilidad": corre las mismas reglas del guardado sin guardar y avisa qué feriados
     * quedan fuera del calendario de recolección. El formulario solo habilita Guardar si no hay errores.
     */
    public function validarDisponibilidad(Request $request): JsonResponse
    {
        $programacion = $request->filled('programacion_id') ? Programacion::find($request->input('programacion_id')) : null;
        $mensajes = $this->validador($request, $programacion)->errors();
        $errores = collect($mensajes->all())->unique()->values();

        $respuesta = ['valido' => $errores->isEmpty(), 'errores' => $errores];

        $dias = (array) $request->input('dias_semana', []);
        $inicio = (string) $request->input('fecha_inicio');
        $fin = (string) $request->input('fecha_termino');

        if ($errores->isEmpty()) {
            $respuesta['dias_de_recoleccion'] = count($this->diasEfectivos($inicio, $fin, $dias));
            $respuesta['feriados_excluidos'] = $this->feriadosExcluidos($inicio, $fin, $dias);
        } elseif (! $mensajes->hasAny(['fecha_inicio', 'fecha_termino', 'dias_semana', 'dias_semana.*', 'turno_id'])) {
            $respuesta['sugerencias'] = $this->sugerenciasDeLaSolicitud($request, $programacion, $dias, $inicio, $fin);
        }

        return response()->json($respuesta);
    }

    /**
     * Sugerencias de reemplazo para el personal con problemas de disponibilidad o ya ocupado en otra programación.
     *
     * @param  array<int, string>  $dias
     * @return array<int, array{reemplazar_id: int, por_id: ?int, rol: string, texto: string}>
     */
    private function sugerenciasDeLaSolicitud(Request $request, ?Programacion $programacion, array $dias, string $inicio, string $fin): array
    {
        $fechas = $this->diasEfectivos($inicio, $fin, $dias);
        $conductorId = $request->filled('conductor_id') ? (int) $request->input('conductor_id') : null;
        $ayudanteIds = array_values(array_filter(array_map('intval', (array) $request->input('ayudantes', []))));

        if ($fechas === [] || ! $request->filled('turno_id')) {
            return [];
        }

        $problemas = $this->problemasDePersonal($conductorId, $ayudanteIds, $fechas);

        // También se sugiere reemplazo para quien ya está en otra programación del mismo turno y fechas
        $enOtraProgramacion = Programacion::with('ayudantes:id')
            ->where('estado', '!=', Programacion::ESTADO_FINALIZADA)
            ->where('turno_id', $request->input('turno_id'))
            ->whereDate('fecha_inicio', '<=', $fin)
            ->whereDate('fecha_termino', '>=', $inicio)
            ->when($programacion, fn ($consulta) => $consulta->where('id', '!=', $programacion->id))
            ->get()
            ->flatMap(fn (Programacion $otra) => [$otra->conductor_id, ...$otra->ayudantes->pluck('id')->all()])
            ->all();

        foreach ([['conductor', $conductorId ? [$conductorId] : []], ['ayudante', $ayudanteIds]] as [$rol, $ids]) {
            foreach ($ids as $id) {
                if (in_array($id, $enOtraProgramacion, true)) {
                    $problemas[] = ['campo' => '', 'mensaje' => '', 'personal_id' => $id, 'rol' => $rol];
                }
            }
        }

        return $this->sugerirReemplazos(
            $problemas,
            array_filter([$conductorId, ...$ayudanteIds]),
            $fechas,
            (int) $request->input('turno_id'),
            $inicio,
            $fin,
            $programacion,
        );
    }

    /**
     * Fechas del rango que sí se recolecta: caen en los días elegidos y no son feriado activo.
     *
     * @param  array<int, string>  $dias
     * @return array<int, string>
     */
    private function diasEfectivos(string $inicio, string $fin, array $dias): array
    {
        $feriados = array_column($this->feriadosExcluidos($inicio, $fin, $dias), 'fecha');

        return array_values(array_diff(Programacion::fechasDeRecoleccion($inicio, $fin, $dias), $feriados));
    }

    /**
     * Feriados activos que caen en los días de recolección del rango y por eso se descartan.
     *
     * @param  array<int, string>  $dias
     * @return array<int, array{fecha: string, fecha_texto: string, descripcion: string}>
     */
    private function feriadosExcluidos(string $inicio, string $fin, array $dias): array
    {
        $fechas = Programacion::fechasDeRecoleccion($inicio, $fin, $dias);

        return Feriado::activosEntre($inicio, $fin)
            ->filter(fn (Feriado $feriado) => in_array($feriado->fecha->toDateString(), $fechas, true))
            ->map(fn (Feriado $feriado) => [
                'fecha' => $feriado->fecha->toDateString(),
                'fecha_texto' => $feriado->fecha->format('d/m/Y'),
                'descripcion' => $feriado->descripcion,
            ])
            ->values()
            ->all();
    }

    /**
     * Actualización masiva de Turno o Vehículo para múltiples programaciones.
     */
    public function actualizacionMasiva(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'programacion_ids' => ['required', 'array', 'min:1'],
            'programacion_ids.*' => ['required', 'exists:programaciones,id'],
            'turno_id' => ['nullable', 'exists:turnos,id'],
            'vehiculo_id' => ['nullable', 'exists:vehicle,id'],
        ], [
            'programacion_ids.required' => 'Debe seleccionar al menos una programación de la tabla.',
            'programacion_ids.min' => 'Debe seleccionar al menos una programación de la tabla.',
        ]);

        if (empty($datos['turno_id']) && empty($datos['vehiculo_id'])) {
            return back()->with('error', 'Debe seleccionar al menos un campo a modificar (Turno o Vehículo).');
        }

        $campos = array_filter([
            'turno_id' => $datos['turno_id'] ?? null,
            'vehiculo_id' => $datos['vehiculo_id'] ?? null,
        ]);

        $seleccionadas = Programacion::with('ayudantes')->whereIn('id', $datos['programacion_ids'])->get();
        $problemas = $this->problemasDeActualizacionMasiva($seleccionadas, $campos);

        if ($problemas !== []) {
            return back()->withErrors(['programacion_ids' => $problemas]);
        }

        foreach ($seleccionadas as $programacion) {
            $antes = $programacion->resumenParaHistorial();
            $programacion->update($campos);
            $cambiosDeLaProgramacion = Programacion::diferencias($antes, $programacion->resumenParaHistorial());

            if ($cambiosDeLaProgramacion !== []) {
                $programacion->registrarHistorial('modificada', 'Modificación masiva.', $cambiosDeLaProgramacion);
            }
        }

        $total = count($datos['programacion_ids']);

        return redirect()->route('panel.programaciones.index')
            ->with('exito', "Se actualizaron {$total} programaciones correctamente.");
    }

    /**
     * Valida la disponibilidad para la creación masiva de programaciones a partir de grupos de personal.
     */
    public function validarMasiva(Request $request): JsonResponse
    {
        $reglas = [
            'fecha_inicio' => ['required', 'date'],
            'fecha_termino' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'grupo_ids' => ['required', 'array', 'min:1'],
            'grupo_ids.*' => ['required', 'integer', 'exists:grupos_personal,id'],
        ];

        $mensajes = [
            'grupo_ids.required' => 'Debe seleccionar al menos un grupo de personal.',
            'grupo_ids.min' => 'Debe seleccionar al menos un grupo de personal.',
            'fecha_termino.after_or_equal' => 'La fecha de término debe ser igual o posterior a la fecha de inicio.',
        ];

        $validadorInicial = Validator::make($request->all(), $reglas, $mensajes);

        if ($validadorInicial->fails()) {
            return response()->json([
                'valido' => false,
                'errores' => $validadorInicial->errors()->all(),
            ]);
        }

        $inicio = (string) $request->input('fecha_inicio');
        $fin = (string) $request->input('fecha_termino');
        $grupoIds = array_map('intval', (array) $request->input('grupo_ids'));

        $grupos = GrupoPersonal::with(['ayudantes', 'turno', 'zona', 'vehiculo', 'conductor'])
            ->whereIn('id', $grupoIds)
            ->get();

        $errores = [];
        $resumenGrupos = [];
        $feriadosTodos = [];

        // 1. Validar cada grupo individualmente
        foreach ($grupos as $grupo) {
            $prefijo = "Grupo «{$grupo->nombre}»";

            if (! $grupo->activo) {
                $errores[] = "{$prefijo}: El grupo está inactivo.";

                continue;
            }

            if (! $grupo->zona || ! $grupo->zona->estado) {
                $errores[] = "{$prefijo}: La zona asignada está inactiva.";
            }

            if (! $grupo->vehiculo || ! $grupo->vehiculo->estado) {
                $errores[] = "{$prefijo}: El vehículo {$grupo->vehiculo?->placa} está inactivo.";
            }

            $ayudanteIds = $grupo->ayudantes->pluck('id')->all();
            $personasTotal = ($grupo->conductor_id ? 1 : 0) + count($ayudanteIds);

            if ($grupo->vehiculo && $personasTotal > $grupo->vehiculo->capacidad_ocupantes) {
                $errores[] = "{$prefijo}: El vehículo {$grupo->vehiculo->placa} solo admite {$grupo->vehiculo->capacidad_ocupantes} personas y el grupo tiene {$personasTotal}.";
            }

            $dias = (array) $grupo->dias_semana;
            $fechasEfectivas = $this->diasEfectivos($inicio, $fin, $dias);

            if ($fechasEfectivas === []) {
                $errores[] = "{$prefijo}: En ese rango no queda ningún día de recolección para los días elegidos (".implode(', ', $dias).').';

                continue;
            }

            $feriadosGrupo = $this->feriadosExcluidos($inicio, $fin, $dias);
            foreach ($feriadosGrupo as $fg) {
                $feriadosTodos[$fg['fecha']] = $fg;
            }

            if ($grupo->conductor_id) {
                if (! $this->tieneFuncion($grupo->conductor_id, 'Conductor')) {
                    $errores[] = "{$prefijo}: El conductor asignado no tiene la función de Conductor.";
                }
            } else {
                $errores[] = "{$prefijo}: No tiene conductor asignado.";
            }

            if ($ayudanteIds === []) {
                $errores[] = "{$prefijo}: No tiene ayudantes asignados.";
            }

            foreach ($ayudanteIds as $ayudanteId) {
                if (! $this->tieneFuncion($ayudanteId, 'Ayudante')) {
                    $errores[] = "{$prefijo}: Uno o más ayudantes no tienen la función de Ayudante.";
                    break;
                }
            }

            // Disponibilidad de personal: contratos y vacaciones
            $problemasPersonal = $this->problemasDePersonal($grupo->conductor_id, $ayudanteIds, $fechasEfectivas);
            foreach ($problemasPersonal as $problema) {
                $errores[] = "{$prefijo}: {$problema['mensaje']}";
            }

            // Validar choques contra programaciones ya existentes en la BD
            $superpuestas = Programacion::with('ayudantes')
                ->where('estado', '!=', Programacion::ESTADO_FINALIZADA)
                ->where('turno_id', $grupo->turno_id)
                ->whereDate('fecha_inicio', '<=', $fin)
                ->whereDate('fecha_termino', '>=', $inicio)
                ->get();

            foreach ($superpuestas as $existente) {
                $diasExistente = (array) $existente->dias_semana;
                if (array_intersect($dias, $diasExistente) === []) {
                    continue;
                }
                foreach ($this->choques($grupo->vehiculo_id, $grupo->conductor_id, $ayudanteIds, $existente) as [, $mensaje]) {
                    $errores[] = "{$prefijo}: {$mensaje}";
                }
            }

            $resumenGrupos[] = [
                'id' => $grupo->id,
                'nombre' => $grupo->nombre,
                'dias_efectivos' => count($fechasEfectivas),
            ];
        }

        // 2. Validar colisiones entre los grupos seleccionados del lote
        $totalSeleccionados = $grupos->count();
        for ($i = 0; $i < $totalSeleccionados; $i++) {
            for ($j = $i + 1; $j < $totalSeleccionados; $j++) {
                $g1 = $grupos[$i];
                $g2 = $grupos[$j];

                if ((int) $g1->turno_id === (int) $g2->turno_id && array_intersect((array) $g1->dias_semana, (array) $g2->dias_semana) !== []) {
                    if ((int) $g1->vehiculo_id === (int) $g2->vehiculo_id) {
                        $errores[] = "Conflicto entre «{$g1->nombre}» y «{$g2->nombre}»: Comparten el mismo vehículo ({$g1->vehiculo?->placa}) en el mismo turno.";
                    }
                    if ((int) $g1->conductor_id === (int) $g2->conductor_id) {
                        $errores[] = "Conflicto entre «{$g1->nombre}» y «{$g2->nombre}»: Comparten el mismo conductor ({$this->nombreDe($g1->conductor_id)}) en el mismo turno.";
                    }
                    $ayudantes1 = $g1->ayudantes->pluck('id')->all();
                    $ayudantes2 = $g2->ayudantes->pluck('id')->all();
                    $compartidos = array_intersect($ayudantes1, $ayudantes2);
                    foreach ($compartidos as $compId) {
                        $errores[] = "Conflicto entre «{$g1->nombre}» y «{$g2->nombre}»: El ayudante {$this->nombreDe($compId)} está en ambos grupos en el mismo turno.";
                    }
                }
            }
        }

        $errores = array_values(array_unique($errores));

        return response()->json([
            'valido' => $errores === [],
            'errores' => $errores,
            'total_grupos' => $grupos->count(),
            'resumen' => $resumenGrupos,
            'feriados_excluidos' => array_values($feriadosTodos),
        ]);
    }

    /**
     * Creación masiva de programaciones a partir de los grupos de personal seleccionados.
     */
    public function generacionMasiva(Request $request): RedirectResponse
    {
        $validacion = $this->validarMasiva($request);
        $resultado = $validacion->getData(true);

        if (! ($resultado['valido'] ?? false)) {
            $errores = $resultado['errores'] ?? ['Error de validación masiva.'];

            return back()->with('error', 'No se pudieron generar las programaciones: '.implode(' ', array_slice($errores, 0, 2)));
        }

        $inicio = (string) $request->input('fecha_inicio');
        $fin = (string) $request->input('fecha_termino');
        $grupoIds = array_map('intval', (array) $request->input('grupo_ids'));

        $grupos = GrupoPersonal::with('ayudantes')->whereIn('id', $grupoIds)->get();
        $creadas = 0;

        DB::transaction(function () use ($grupos, $inicio, $fin, &$creadas) {
            foreach ($grupos as $grupo) {
                $programacion = Programacion::create([
                    'zona_id' => $grupo->zona_id,
                    'vehiculo_id' => $grupo->vehiculo_id,
                    'conductor_id' => $grupo->conductor_id,
                    'turno_id' => $grupo->turno_id,
                    'dias_semana' => $grupo->dias_semana,
                    'fecha_inicio' => $inicio,
                    'fecha_termino' => $fin,
                    'grupo_personal_id' => $grupo->id,
                    'estado' => Programacion::ESTADO_PENDIENTE,
                ]);

                $programacion->ayudantes()->sync($grupo->ayudantes->pluck('id')->all());

                $resumen = $programacion->resumenParaHistorial();
                $programacion->registrarHistorial(
                    'creada',
                    "Creada en programación masiva a partir del grupo «{$grupo->nombre}».",
                    Programacion::diferencias([], $resumen),
                );

                $creadas++;
            }
        });

        return redirect()->route('panel.programaciones.index')
            ->with('exito', "Se crearon {$creadas} programaciones correctamente mediante la programación masiva.");
    }

    /**
     * Eliminación de programación con validación defensiva de recorridos.
     */
    public function destroy(Programacion $programacion): RedirectResponse
    {
        if ($error = $this->errorSiEstaFinalizada($programacion)) {
            return back()->with('error', $error);
        }

        if ($programacion->recorridos()->exists()) {
            return back()->with('error', 'No se puede eliminar una programación que tiene recorridos registrados.');
        }

        $programacion->ayudantes()->detach();
        $programacion->delete();

        return redirect()->route('panel.programaciones.index')->with('exito', 'Programación eliminada correctamente.');
    }

    /**
     * Valida los datos, ayudantes dinámicos, contratos, vacaciones y unicidad compuesta.
     *
     * @return array<string, mixed>
     */
    private function validar(Request $request, ?Programacion $programacion = null): array
    {
        return $this->validador($request, $programacion)->validate();
    }

    /**
     * Construye el validador sin ejecutarlo: lo usan el guardado (que lanza los errores) y
     * "Validar Disponibilidad" (que solo los informa).
     */
    private function validador(Request $request, ?Programacion $programacion = null): ValidatorContract
    {
        $reglas = [
            'zona_id' => ['required', 'exists:zonas,id'],
            'vehiculo_id' => ['required', 'exists:vehicle,id'],
            'conductor_id' => ['required', 'exists:personal,id'],
            'ayudantes' => ['required', 'array', 'min:1'],
            'ayudantes.*' => ['required', 'exists:personal,id', 'distinct'],
            'turno_id' => ['required', 'exists:turnos,id'],
            'dias_semana' => ['required', 'array', 'min:1'],
            'dias_semana.*' => ['required', Rule::in(Programacion::DIAS_SEMANA), 'distinct'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_termino' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'grupo_personal_id' => ['nullable', 'exists:grupos_personal,id'],
        ];

        $mensajes = [
            'ayudantes.required' => 'Debe asignar al menos un ayudante a la programación.',
            'ayudantes.min' => 'Debe asignar al menos un ayudante a la programación.',
            'ayudantes.*.distinct' => 'No puede seleccionar al mismo ayudante más de una vez.',
            'dias_semana.required' => 'Debe seleccionar al menos un día de la semana.',
            'dias_semana.min' => 'Debe seleccionar al menos un día de la semana.',
            'fecha_termino.after_or_equal' => 'La fecha de término debe ser igual o posterior a la fecha de inicio.',
        ];

        $validador = Validator::make($request->all(), $reglas, $mensajes);

        $validador->after(function ($validador) use ($request, $programacion) {
            // Un grupo inactivo no se usa para programar (salvo que la programación ya viniera de él)
            $grupo = $request->filled('grupo_personal_id') ? GrupoPersonal::find($request->input('grupo_personal_id')) : null;

            if ($grupo && ! $grupo->activo && $programacion?->grupo_personal_id !== $grupo->id) {
                $validador->errors()->add('grupo_personal_id', 'El grupo seleccionado está inactivo.');
            }

            $turnoId = $request->input('turno_id');
            $fechaInicio = $request->input('fecha_inicio');
            $fechaTermino = $request->input('fecha_termino');
            $vehiculoId = $request->input('vehiculo_id');
            $conductorId = $request->input('conductor_id');
            $ayudantes = (array) $request->input('ayudantes', []);

            if (! $turnoId || ! $fechaInicio || ! $fechaTermino) {
                return;
            }

            // 0. Debe quedar al menos un día de recolección: coincidir con los días elegidos y no ser feriado
            $fechasDeRecoleccion = [];

            if (! $validador->errors()->hasAny(['fecha_inicio', 'fecha_termino', 'dias_semana', 'dias_semana.*'])) {
                $fechasDeRecoleccion = $this->diasEfectivos($fechaInicio, $fechaTermino, (array) $request->input('dias_semana', []));

                if ($fechasDeRecoleccion === []) {
                    $validador->errors()->add('dias_semana', 'En ese rango no queda ningún día de recolección: los días elegidos no coinciden con las fechas o todas son feriados.');
                }
            }

            // 1. Conductor no puede estar en la lista de ayudantes
            if ($conductorId && in_array((int) $conductorId, array_map('intval', $ayudantes), true)) {
                $validador->errors()->add('conductor_id', 'El conductor no puede ser asignado también como ayudante.');
                $validador->errors()->add('ayudantes', 'El conductor no puede repetirse en la lista de ayudantes.');
            }

            // 1.1 Cada persona debe tener la función que le corresponde
            if ($conductorId && ! $this->tieneFuncion($conductorId, 'Conductor')) {
                $validador->errors()->add('conductor_id', 'La persona seleccionada como conductor no tiene la función de Conductor.');
            }

            $ayudantesValidos = array_filter($ayudantes);

            foreach ($ayudantesValidos as $ayudanteId) {
                if (! $this->tieneFuncion($ayudanteId, 'Ayudante')) {
                    $validador->errors()->add('ayudantes', 'Uno o más ayudantes no tienen la función de Ayudante.');
                    break;
                }
            }

            // 1.2 El vehículo debe estar activo (salvo que ya fuera el de esta programación) y alcanzar para todo el personal
            $vehiculo = $vehiculoId ? Vehiculo::find($vehiculoId) : null;

            if ($vehiculo) {
                if (! $vehiculo->estado && $programacion?->vehiculo_id !== $vehiculo->id) {
                    $validador->errors()->add('vehiculo_id', 'El vehículo seleccionado está inactivo.');
                }

                $personasAsignadas = ($conductorId ? 1 : 0) + count($ayudantesValidos);

                if ($personasAsignadas > $vehiculo->capacidad_ocupantes) {
                    $validador->errors()->add('ayudantes', "El vehículo solo admite {$vehiculo->capacidad_ocupantes} personas (conductor incluido) y se asignaron {$personasAsignadas}.");
                }
            }

            // 2. Personal con contrato vigente y sin vacaciones aprobadas en los días de recolección: se nombra a la
            // persona y las fechas afectadas
            foreach ($this->problemasDePersonal($conductorId ? (int) $conductorId : null, array_map('intval', $ayudantesValidos), $fechasDeRecoleccion) as $problema) {
                $validador->errors()->add($problema['campo'], $problema['mensaje']);
            }

            // 3. Unicidad Compuesta: no coincidir en Turno, Vehículo, Conductor ni Ayudantes para fechas superpuestas
            $superpuestas = Programacion::with('ayudantes')
                ->where('estado', '!=', Programacion::ESTADO_FINALIZADA)
                ->where('turno_id', $turnoId)
                ->whereDate('fecha_inicio', '<=', $fechaTermino)
                ->whereDate('fecha_termino', '>=', $fechaInicio)
                ->when($programacion, fn ($q) => $q->where('id', '!=', $programacion->id))
                ->get();

            foreach ($superpuestas as $existente) {
                foreach ($this->choques($vehiculoId, $conductorId, $ayudantes, $existente) as [$campo, $mensaje]) {
                    $validador->errors()->add($campo, $mensaje);
                }
            }
        });

        return $validador;
    }

    private function tieneFuncion(mixed $personalId, string $funcion): bool
    {
        return Personal::whereKey($personalId)->whereHas('funcion', fn ($q) => $q->where('nombre', $funcion))->exists();
    }

    /**
     * Qué recursos (vehículo, conductor, ayudantes) de una asignación ya están usados por otra programación
     * del mismo turno con fechas superpuestas. El llamador filtra turno y fechas. Cada persona se nombra.
     *
     * @param  array<int, mixed>  $ayudantes
     * @return array<int, array{0: string, 1: string}> pares [campo, mensaje]
     */
    private function choques(mixed $vehiculoId, mixed $conductorId, array $ayudantes, Programacion $existente): array
    {
        $choques = [];

        if ($vehiculoId && (int) $existente->vehiculo_id === (int) $vehiculoId) {
            $choques[] = ['vehiculo_id', 'El vehículo ya está asignado a otra programación en el mismo turno con fechas superpuestas.'];
        }

        if ($conductorId && ((int) $existente->conductor_id === (int) $conductorId
            || $existente->ayudantes->contains('id', (int) $conductorId))) {
            $choques[] = ['conductor_id', $this->nombreDe($conductorId).': ya tiene una asignación en este turno con fechas superpuestas.'];
        }

        foreach (array_filter($ayudantes) as $ayudanteId) {
            if ((int) $existente->conductor_id === (int) $ayudanteId
                || $existente->ayudantes->contains('id', (int) $ayudanteId)) {
                $choques[] = ['ayudantes', $this->nombreDe($ayudanteId).': ya está asignado a otra programación en el mismo turno con fechas superpuestas.'];
            }
        }

        return $choques;
    }

    private function nombreDe(mixed $personalId): string
    {
        return Personal::withTrashed()->find($personalId)?->nombre_legible ?? 'Una persona';
    }

    /**
     * Problemas de disponibilidad del personal en los días de recolección: sin contrato vigente o con vacaciones
     * aprobadas. Se revisa fecha por fecha, así cada problema dice qué fechas afecta.
     *
     * @param  array<int, int>  $ayudanteIds
     * @param  array<int, string>  $fechas  días de recolección (Y-m-d)
     * @return array<int, array{campo: string, mensaje: string, personal_id: int, rol: string}>
     */
    private function problemasDePersonal(?int $conductorId, array $ayudanteIds, array $fechas): array
    {
        if ($fechas === []) {
            return [];
        }

        $personas = Personal::with(['contratos', 'vacaciones'])
            ->whereIn('id', array_filter([$conductorId, ...$ayudanteIds]))
            ->get()
            ->keyBy('id');

        $asignaciones = $conductorId ? [[$conductorId, 'conductor_id', 'conductor']] : [];

        foreach ($ayudanteIds as $ayudanteId) {
            $asignaciones[] = [$ayudanteId, 'ayudantes', 'ayudante'];
        }

        $problemas = [];

        foreach ($asignaciones as [$personalId, $campo, $rol]) {
            $persona = $personas->get($personalId);

            if (! $persona) {
                continue;
            }

            $sinContrato = $this->fechasSinContrato($persona, $fechas);
            $enVacaciones = $this->fechasEnVacaciones($persona, $fechas);

            if ($sinContrato !== []) {
                $problemas[] = [
                    'campo' => $campo,
                    'mensaje' => "{$persona->nombre_legible}: no tiene contrato vigente en días de recolección (afecta {$this->textoDeFechas($sinContrato)}).",
                    'personal_id' => $persona->id,
                    'rol' => $rol,
                ];
            }

            if ($enVacaciones !== []) {
                $problemas[] = [
                    'campo' => $campo,
                    'mensaje' => "{$persona->nombre_legible}: tiene vacaciones aprobadas en días de recolección (afecta {$this->textoDeFechas($enVacaciones)}).",
                    'personal_id' => $persona->id,
                    'rol' => $rol,
                ];
            }
        }

        return $problemas;
    }

    /**
     * Fechas en las que ningún contrato activo cubre a la persona.
     *
     * @param  array<int, string>  $fechas
     * @return array<int, string>
     */
    private function fechasSinContrato(Personal $persona, array $fechas): array
    {
        return array_values(array_filter($fechas, fn (string $fecha) => ! $persona->contratos->contains(
            fn (Contrato $contrato) => $contrato->activo
                && $contrato->fecha_inicio->toDateString() <= $fecha
                && ($contrato->fecha_termino === null || $contrato->fecha_termino->toDateString() >= $fecha)
        )));
    }

    /**
     * Fechas en las que la persona tiene vacaciones aprobadas (las pendientes o rechazadas no cuentan).
     *
     * @param  array<int, string>  $fechas
     * @return array<int, string>
     */
    private function fechasEnVacaciones(Personal $persona, array $fechas): array
    {
        return array_values(array_filter($fechas, fn (string $fecha) => $persona->vacaciones->contains(
            fn (Vacacion $vacacion) => $vacacion->estado === Vacacion::ESTADO_APROBADO
                && Carbon::parse($vacacion->fecha_inicio)->toDateString() <= $fecha
                && Carbon::parse($vacacion->fecha_fin)->toDateString() >= $fecha
        )));
    }

    /**
     * "01/04/2026, 03/04/2026, 05/04/2026 y 4 días más": las 3 primeras fechas y cuántas faltan.
     *
     * @param  array<int, string>  $fechas
     */
    private function textoDeFechas(array $fechas): string
    {
        $formateadas = array_map(fn (string $fecha) => Carbon::parse($fecha)->format('d/m/Y'), $fechas);
        $resto = count($formateadas) - 3;

        return implode(', ', array_slice($formateadas, 0, 3))
            .($resto > 0 ? ' y '.$resto.($resto === 1 ? ' día más' : ' días más') : '');
    }

    /**
     * Por cada persona con problemas, propone a alguien de su misma función que esté libre en todas las fechas:
     * activo, con contrato que cubra todos los días, sin vacaciones aprobadas y sin otra programación en ese turno.
     *
     * @param  array<int, array{campo: string, mensaje: string, personal_id: int, rol: string}>  $problemas
     * @param  array<int, int>  $asignados  conductor y ayudantes ya elegidos
     * @param  array<int, string>  $fechas
     * @return array<int, array{reemplazar_id: int, por_id: ?int, rol: string, texto: string}>
     */
    private function sugerirReemplazos(array $problemas, array $asignados, array $fechas, int $turnoId, string $inicio, string $fin, ?Programacion $programacion): array
    {
        $ocupados = Programacion::with('ayudantes:id')
            ->where('estado', '!=', Programacion::ESTADO_FINALIZADA)
            ->where('turno_id', $turnoId)
            ->whereDate('fecha_inicio', '<=', $fin)
            ->whereDate('fecha_termino', '>=', $inicio)
            ->when($programacion, fn ($consulta) => $consulta->where('id', '!=', $programacion->id))
            ->get()
            ->flatMap(fn (Programacion $otra) => [$otra->conductor_id, ...$otra->ayudantes->pluck('id')->all()])
            ->all();

        $excluidos = $asignados;
        $sugerencias = [];

        foreach (collect($problemas)->unique('personal_id') as $problema) {
            $funcion = $problema['rol'] === 'conductor' ? 'Conductor' : 'Ayudante';
            $nombre = $this->nombreDe($problema['personal_id']);

            $candidato = Personal::with(['contratos', 'vacaciones'])
                ->whereHas('funcion', fn ($consulta) => $consulta->where('nombre', $funcion))
                ->where('activo', true)
                ->whereNotIn('id', array_merge($excluidos, $ocupados))
                ->ordenado()
                ->get()
                ->first(fn (Personal $persona) => $this->fechasSinContrato($persona, $fechas) === []
                    && $this->fechasEnVacaciones($persona, $fechas) === []);

            if ($candidato) {
                $excluidos[] = $candidato->id;
            }

            $sugerencias[] = [
                'reemplazar_id' => $problema['personal_id'],
                'por_id' => $candidato?->id,
                'rol' => $problema['rol'],
                'texto' => $candidato
                    ? "Reemplazar a {$nombre} con {$candidato->nombre_legible}"
                    : 'No hay '.($funcion === 'Conductor' ? 'conductores' : 'ayudantes')." libres en todas esas fechas para reemplazar a {$nombre}",
                'por_nombre' => $candidato?->nombre_legible,
            ];
        }

        return $sugerencias;
    }

    /**
     * Revisa cada programación como quedaría tras el cambio masivo: vehículo activo y sin choques
     * con las programaciones que no se están modificando ni entre las propias seleccionadas.
     *
     * @param  EloquentCollection<int, Programacion>  $seleccionadas
     * @param  array<string, mixed>  $cambios
     * @return array<int, string>
     */
    private function problemasDeActualizacionMasiva(EloquentCollection $seleccionadas, array $cambios): array
    {
        $problemas = [];

        foreach ($seleccionadas->where('estado', Programacion::ESTADO_FINALIZADA) as $finalizada) {
            $problemas[] = "Programación #{$finalizada->id}: está finalizada y no se puede modificar.";
        }

        if (isset($cambios['vehiculo_id']) && ! Vehiculo::whereKey($cambios['vehiculo_id'])->where('estado', true)->exists()) {
            $problemas[] = 'El vehículo seleccionado está inactivo.';
        }

        $resultantes = $seleccionadas->map(fn (Programacion $p) => (object) [
            'id' => $p->id,
            'turno_id' => $cambios['turno_id'] ?? $p->turno_id,
            'vehiculo_id' => $cambios['vehiculo_id'] ?? $p->vehiculo_id,
            'programacion' => $p,
        ]);

        foreach ($resultantes as $nueva) {
            $original = $nueva->programacion;
            $ayudantes = $original->ayudantes->pluck('id')->all();
            $vehiculo = Vehiculo::find($nueva->vehiculo_id);
            $personas = count($ayudantes) + 1;

            if ($vehiculo && $personas > $vehiculo->capacidad_ocupantes) {
                $problemas[] = "Programación #{$original->id}: el vehículo {$vehiculo->placa} solo admite {$vehiculo->capacidad_ocupantes} personas y la programación tiene {$personas}.";
            }

            $otras = Programacion::with('ayudantes')
                ->where('turno_id', $nueva->turno_id)
                ->whereDate('fecha_inicio', '<=', $original->fecha_termino)
                ->whereDate('fecha_termino', '>=', $original->fecha_inicio)
                ->whereNotIn('id', $seleccionadas->pluck('id'))
                ->where('estado', '!=', Programacion::ESTADO_FINALIZADA)
                ->get();

            // Las otras seleccionadas, con el turno y vehículo que tendrían después del cambio
            $otrasSeleccionadas = $resultantes
                ->where('id', '!=', $nueva->id)
                ->where('turno_id', $nueva->turno_id)
                ->filter(fn ($o) => $o->programacion->fecha_inicio <= $original->fecha_termino
                    && $o->programacion->fecha_termino >= $original->fecha_inicio)
                ->map(function ($o) {
                    $copia = $o->programacion->replicate();
                    $copia->id = $o->id;
                    $copia->vehiculo_id = $o->vehiculo_id;
                    $copia->setRelation('ayudantes', $o->programacion->ayudantes);

                    return $copia;
                });

            foreach ($otras->concat($otrasSeleccionadas) as $existente) {
                foreach ($this->choques($nueva->vehiculo_id, $original->conductor_id, $ayudantes, $existente) as [, $mensaje]) {
                    $problemas[] = "Programación #{$original->id}: {$mensaje}";
                }
            }
        }

        return array_values(array_unique($problemas));
    }
}
