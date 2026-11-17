<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Feriado;
use App\Models\GrupoPersonal;
use App\Models\MotivoCambio;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Recorrido;
use App\Models\Turno;
use App\Models\Vacacion;
use App\Models\Vehiculo;
use App\Models\Zona;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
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

        // Aseguramos que todas las programaciones coincidentes tengan sus recorridos generados
        // para que se listen día por día en la tabla operativa del módulo.
        $sinRecorridos = (clone $filtradas)->doesntHave('recorridos')->get();
        foreach ($sinRecorridos as $programacionSinRecorridos) {
            $programacionSinRecorridos->generarDias();
        }

        // La tabla lista cada línea del detalle (un registro por día), en orden de registro: las
        // programaciones más recientes primero y, dentro de cada una, sus días en orden de fecha.
        // Los filtros de arriba recortan en el servidor; la búsqueda rápida, el orden y la paginación
        // los hace DataTables en el navegador, como en el resto del panel.
        /** @var Collection<int, Recorrido> $lineas */
        $lineas = Recorrido::with([
            'programacion.vehiculo.modelo',
            'programacion.conductor',
            'programacion.ayudantes',
            'programacion.turno',
            'programacion.zona',
            'programacion.recorridos' => fn ($consulta) => $consulta->select('id', 'programacion_id', 'fecha_ejecucion', 'estado')->orderBy('fecha_ejecucion'),
            'turno',
            'vehiculo.modelo',
            'conductor',
            'ayudantes',
        ])
            ->whereIn('programacion_id', $filtradas->select('id'))
            ->when($filtros['desde'], fn ($consulta, $desde) => $consulta->whereDate('fecha_ejecucion', '>=', $desde))
            ->when($filtros['hasta'], fn ($consulta, $hasta) => $consulta->whereDate('fecha_ejecucion', '<=', $hasta))
            ->orderByDesc('programacion_id')
            ->orderBy('fecha_ejecucion')
            ->get();

        // Lo que la tabla muestra de cada día ya calculado aquí, para que la vista solo lo pinte
        $filas = $lineas->map(fn (Recorrido $linea, int $indice): object => $this->filaDeLaTabla($linea, $lineas[$indice - 1] ?? null));
        $hayFiltros = collect($filtros)->filter()->isNotEmpty();

        /** @var Collection<int, Programacion> $programaciones */
        $programaciones = $lineas->pluck('programacion')->unique('id')->values();

        /** @var Collection<int, Vehiculo> $vehiculos */
        $vehiculos = Vehiculo::where('estado', true)->with('modelo')->orderBy('placa')->get();
        $hoy = now()->toDateString();
        $tiposContratados = Contrato::TIPOS;

        $asignadosEnPantalla = $programaciones->pluck('conductor_id')
            ->merge($programaciones->flatMap(fn ($p) => $p->ayudantes->pluck('id')))
            ->filter();

        // Catálogos: personal con contrato vigente. Quien tiene vacaciones aprobadas no se oculta: se muestra con
        // el aviso, y al guardar se valida día por día contra los días de recolección.
        /** @var Collection<int, Personal> $conductores */
        $conductores = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Conductor'))
            ->where(fn ($q) => $q->conContratoVigente($hoy, null, $tiposContratados)->orWhereIn('id', $asignadosEnPantalla))
            ->ordenado()->get();

        /** @var Collection<int, Personal> $ayudantes */
        $ayudantes = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Ayudante'))
            ->where(fn ($q) => $q->conContratoVigente($hoy, null, $tiposContratados)->orWhereIn('id', $asignadosEnPantalla))
            ->ordenado()->get();

        $avisosVacaciones = Vacacion::avisosPorPersona($hoy);

        /** @var Collection<int, Turno> $turnos */
        $turnos = Turno::orderBy('hora_inicio')->get();
        // Solo grupos activos (más el que ya usa alguna programación de la página, para poder editarla)
        /** @var Collection<int, GrupoPersonal> $grupos */
        $grupos = GrupoPersonal::with(['ayudantes', 'turno', 'zona', 'vehiculo', 'conductor'])
            ->where(fn ($consulta) => $consulta->where('activo', true)->orWhereIn('id', $programaciones->pluck('grupo_personal_id')->filter()))
            ->orderBy('nombre')
            ->get();
        /** @var Collection<int, Zona> $zonas */
        $zonas = Zona::where('estado', true)->orWhereIn('id', $programaciones->pluck('zona_id'))->orderBy('nombre')->get();

        // Catálogos de las tarjetas de Programación Masiva: activos, más quien ya está en algún grupo
        // (si no, su select aparecería vacío y no se vería a quién hay que reemplazar)
        $personalDeGrupos = $grupos->pluck('conductor_id')->merge($grupos->flatMap(fn ($g) => $g->ayudantes->pluck('id')))->filter();

        /** @var Collection<int, Personal> $todosConductores */
        $todosConductores = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Conductor'))
            ->where(fn ($q) => $q->where('activo', true)->orWhereIn('id', $personalDeGrupos))
            ->ordenado()
            ->get();

        /** @var Collection<int, Personal> $todosAyudantes */
        $todosAyudantes = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Ayudante'))
            ->where(fn ($q) => $q->where('activo', true)->orWhereIn('id', $personalDeGrupos))
            ->ordenado()
            ->get();

        // Lo que el modal de Nueva Programación copia al elegir un grupo (zona, turno y vehículo quedan fijos)
        $gruposParaJs = $grupos->mapWithKeys(fn (GrupoPersonal $grupo): array => [$grupo->id => [
            'zona' => ['id' => $grupo->zona_id, 'texto' => $grupo->zona->nombre],
            'turno' => ['id' => $grupo->turno_id, 'texto' => $grupo->turno->nombre],
            'vehiculo' => ['id' => $grupo->vehiculo_id, 'texto' => $grupo->vehiculo->placa],
            'conductor' => ['id' => $grupo->conductor_id, 'texto' => $grupo->conductor->nombre_completo],
            'ayudantes' => $grupo->ayudantes->map(fn (Personal $ayudante): array => ['id' => $ayudante->id, 'texto' => $ayudante->nombre_completo])->values(),
            'dias' => $grupo->dias_semana,
        ]]);

        // Tarjetas de la Programación Masiva: solo grupos activos
        $tarjetasMasiva = $grupos->where('activo', true)->map(fn (GrupoPersonal $grupo): array => $this->tarjetaDeGrupo($grupo))->values();

        /** @var Collection<int, MotivoCambio> $motivosCambio */
        $motivosCambio = MotivoCambio::where('activo', true)->orderBy('nombre')->get();

        return view('panel.programaciones.Index', compact(
            'filas',
            'hayFiltros',
            'gruposParaJs',
            'tarjetasMasiva',
            'programaciones',
            'vehiculos',
            'conductores',
            'ayudantes',
            'avisosVacaciones',
            'todosConductores',
            'todosAyudantes',
            'turnos',
            'zonas',
            'grupos',
            'busqueda',
            'filtros',
            'erroresDeFiltro',
            'motivosCambio'
        ));
    }

    /**
     * Una tarjeta de la Programación Masiva: el grupo, su turno (para el filtro por turno), el color
     * de la etiqueta del turno y los ayudantes con un select por cada uno (como mínimo dos).
     *
     * @return array{grupo: GrupoPersonal, turno: string, color_turno: string, ayudantes: \Illuminate\Support\Collection<int, ?int>}
     */
    private function tarjetaDeGrupo(GrupoPersonal $grupo): array
    {
        $turno = mb_strtolower($grupo->turno->nombre ?? '');

        return [
            'grupo' => $grupo,
            'turno' => $turno,
            'color_turno' => match (true) {
                str_contains($turno, 'mañana') => 'bg-warning text-dark',
                str_contains($turno, 'tarde') => 'bg-info text-dark',
                str_contains($turno, 'noche') => 'bg-dark text-white',
                default => 'bg-primary text-white',
            },
            'ayudantes' => $grupo->ayudantes->pluck('id')->pad(max(2, $grupo->ayudantes->count()), null),
        ];
    }

    /**
     * Una fila de la tabla (un día de una programación) con todo lo que la vista muestra ya calculado:
     * textos, colores de las etiquetas, qué botones van y sus rutas.
     *
     * @return object{programacion_id: int, recorrido_id: int, posicion: int, total_dias: int, separar: bool, es_hoy: bool,
     *     estado_programacion: string, color_estado_programacion: string, fecha: string, fecha_orden: string, dia_semana: string,
     *     turno_id: ?int, turno: string, horario: string, vehiculo_id: ?int, placa: string, vehiculo: string,
     *     conductor_id: ?int, conductor: string, ayudantes: array<int, array{id: int, nombre: string}>, zona: string,
     *     estado_dia: string, color_estado_dia: string, horas_reales: ?string, nombre: string,
     *     bloqueada: bool, motivo_bloqueo: string, se_puede_modificar: bool, se_puede_eliminar: bool,
     *     url_ver: string, url_historial: string, url_finalizar: string, url_modificar: string, url_eliminar: string}
     */
    private function filaDeLaTabla(Recorrido $linea, ?Recorrido $anterior): object
    {
        $programacion = $linea->programacion;
        $fecha = $linea->fecha_ejecucion;
        $yaPaso = $fecha->isBefore(today());

        [$estadoProgramacion, $colorEstadoProgramacion] = match ($programacion->estado) {
            'finalizada' => ['Finalizada', 'etiqueta-verde'],
            'iniciado' => ['Iniciada', 'etiqueta-azul'],
            'reprogramado' => ['Reprogramado', 'etiqueta-ambar'],
            default => ['Pendiente', 'etiqueta-gris'],
        };

        [$estadoDia, $colorEstadoDia] = match ($linea->estado) {
            'en_curso' => ['En curso', 'etiqueta-azul'],
            'completado' => ['Completado', 'etiqueta-verde'],
            'cancelado' => ['Cancelado', 'etiqueta-roja'],
            default => $yaPaso ? ['No realizado', 'etiqueta-ambar'] : ['Pendiente', 'etiqueta-gris'],
        };

        // Turno y vehículo son los de este día (un cambio individual puede haberlos cambiado solo aquí)
        $horario = $linea->turno ? substr($linea->turno->hora_inicio, 0, 5).' - '.substr($linea->turno->hora_fin, 0, 5) : '';
        $placa = $linea->vehiculo->placa ?? '—';
        $finalizada = $programacion->estado === Programacion::ESTADO_FINALIZADA;

        return (object) [
            'programacion_id' => $programacion->id,
            'recorrido_id' => $linea->id,
            'posicion' => $programacion->recorridos->search(fn ($dia) => $dia->id === $linea->id) + 1,
            'total_dias' => $programacion->recorridos->count(),
            // Una línea gruesa separa una programación de la siguiente
            'separar' => $anterior !== null && $anterior->programacion_id !== $linea->programacion_id,
            'es_hoy' => $fecha->isToday(),
            'estado_programacion' => $estadoProgramacion,
            'color_estado_programacion' => $colorEstadoProgramacion,

            'fecha' => $fecha->format('d/m/Y'),
            'fecha_orden' => $fecha->format('Y-m-d'),
            'dia_semana' => ucfirst($fecha->locale('es')->dayName),

            'turno_id' => $linea->turno_id,
            'turno' => $linea->turno->nombre ?? '—',
            'horario' => $horario,
            'vehiculo_id' => $linea->vehiculo_id,
            'placa' => $placa,
            'vehiculo' => $linea->vehiculo?->modelo ? $placa.' - '.$linea->vehiculo->modelo->nombre : $placa,
            'conductor_id' => $linea->conductor_id,
            'conductor' => $linea->conductor->nombre_completo ?? '—',
            'ayudantes' => $linea->ayudantes->map(fn (Personal $ayudante): array => ['id' => $ayudante->id, 'nombre' => $ayudante->nombre_completo])->all(),
            'zona' => $programacion->zona->nombre ?? 'Zona #'.$programacion->zona_id,

            'estado_dia' => $estadoDia,
            'color_estado_dia' => $colorEstadoDia,
            'horas_reales' => $linea->hora_inicio_real
                ? $linea->hora_inicio_real->format('H:i').' – '.($linea->hora_fin_real?->format('H:i') ?? '…')
                : null,

            // Nombre con que se pregunta al finalizar o eliminar
            'nombre' => 'Programación #'.$programacion->id.' ('.($programacion->vehiculo->placa ?? '').' - '.($programacion->turno->nombre ?? '').')',
            // Un día ya iniciado o terminado, o una programación finalizada, ya no se modifica
            'bloqueada' => $finalizada || $linea->estado !== 'pendiente',
            'motivo_bloqueo' => $finalizada
                ? 'Programación finalizada: no se puede modificar ni eliminar'
                : 'Este día ya se inició o terminó: no se puede modificar ni eliminar',
            // El cambio individual no se ofrece en un día que ya pasó
            'se_puede_modificar' => ! $yaPaso,
            // Eliminar borra todos los días: solo si ninguno se inició (igual que en destroy)
            'se_puede_eliminar' => $programacion->recorridos->every(fn ($dia) => $dia->estado === 'pendiente'),

            'url_ver' => route('panel.programaciones.show', $programacion),
            'url_historial' => route('panel.programaciones.historial', $programacion),
            'url_finalizar' => route('panel.programaciones.finalizar', $programacion),
            'url_modificar' => route('panel.programaciones.modificar-cesta', $programacion),
            'url_eliminar' => route('panel.programaciones.destroy', $programacion),
        ];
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
                'reprogramado' => 'Reprogramado',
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
            'estado' => ['nullable', Rule::in(['pendiente', 'iniciado', 'reprogramado', 'finalizada'])],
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
            'q' => trim((string) ($request->query('q') ?: $request->query('buscar'))),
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
                    if (is_numeric($busqueda)) {
                        $grupo->orWhere('id', (int) $busqueda);
                    }
                    $grupo->orWhereHas('conductor', function ($q) use ($busqueda) {
                        $q->where('nombres', 'like', "%{$busqueda}%")
                            ->orWhere('apellido_paterno', 'like', "%{$busqueda}%")
                            ->orWhere('apellido_materno', 'like', "%{$busqueda}%")
                            ->orWhere('dni', 'like', "%{$busqueda}%");
                    })->orWhereHas('vehiculo', function ($q) use ($busqueda) {
                        $q->where('placa', 'like', "%{$busqueda}%");
                    })->orWhereHas('turno', function ($q) use ($busqueda) {
                        $q->where('nombre', 'like', "%{$busqueda}%");
                    })->orWhereHas('zona', function ($q) use ($busqueda) {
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

        // Conductores y ayudantes contratados. Si tienen vacaciones aprobadas en ese rango se muestran con el aviso
        $conductores = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Conductor'))
            ->conContratoVigente($desde, $hasta, $tiposContratados)
            ->ordenado()
            ->get();

        $ayudantes = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Ayudante'))
            ->conContratoVigente($desde, $hasta, $tiposContratados)
            ->ordenado()
            ->get();

        $avisos = Vacacion::avisosPorPersona($desde, $hasta);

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
                'vacaciones' => $avisos->get($c->id),
            ]),
            'ayudantes' => $ayudantes->map(fn ($a) => [
                'id' => $a->id,
                'nombre' => $a->nombre_completo,
                'vacaciones' => $avisos->get($a->id),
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

        $programacion = DB::transaction(function () use ($datos, $ayudantes) {
            $programacion = Programacion::create($datos);
            $programacion->ayudantes()->sync($ayudantes);
            $programacion->generarDias();

            return $programacion;
        });

        $resumen = $programacion->resumenParaHistorial();
        $programacion->registrarHistorial(
            'creada',
            $programacion->grupo ? "Creada a partir del grupo «{$programacion->grupo->nombre}»." : 'Creada de forma individual.',
            Programacion::diferencias([], $resumen),
        );

        return redirect()->route('panel.programaciones.index')->with('exito', 'Programación registrada correctamente.');
    }

    public function show(Request $request, Programacion $programacion): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $programacion->load([
                'zona',
                'turno',
                'vehiculo.modelo',
                'conductor.funcion',
                'ayudantes.funcion',
                'grupo',
                'historial' => fn ($q) => $q->latest('id'),
                'recorridos' => fn ($q) => $q->orderBy('fecha_ejecucion'),
                'recorridos.turno',
                'recorridos.vehiculo',
                'recorridos.conductor',
                'recorridos.ayudantes',
            ]);

            $historialFormateado = $programacion->historial->map(function ($registro) {
                $cambios = collect($registro->cambios ?? []);
                $items = [];
                // A qué día se refiere: un cambio individual tiene fecha; crear o finalizar es de toda la programación
                $dia = $registro->fecha ? $registro->fecha->format('d/m/Y') : 'Toda la programación';

                if ($cambios->isNotEmpty()) {
                    foreach ($cambios as $campo => $detalle) {
                        $campoLimpio = mb_strtolower((string) $campo);
                        $tipo = match ($campoLimpio) {
                            'turno' => 'Turno',
                            'vehículo', 'vehiculo' => 'Vehículo',
                            'conductor', 'ayudantes', 'personal' => 'Personal',
                            default => ucfirst((string) $campo),
                        };

                        $items[] = [
                            'fecha' => $registro->created_at->format('d/m/Y H:i'),
                            'dia' => $dia,
                            'tipo' => $tipo,
                            'campo' => (string) $campo,
                            'anterior' => $detalle['antes'] ?? '—',
                            'nuevo' => $detalle['despues'] ?? '—',
                            'motivo' => $detalle['motivo'] ?? ($registro->detalle ?? 'Sin motivo registrado'),
                            'usuario' => $registro->usuario_nombre ?? 'Sistema',
                        ];
                    }
                } else {
                    $items[] = [
                        'fecha' => $registro->created_at->format('d/m/Y H:i'),
                        'dia' => $dia,
                        'tipo' => ucfirst($registro->accion),
                        'campo' => 'Estado',
                        'anterior' => '—',
                        'nuevo' => '—',
                        'motivo' => $registro->detalle ?? 'Sin motivo registrado',
                        'usuario' => $registro->usuario_nombre ?? 'Sistema',
                    ];
                }

                return $items;
            })->flatten(1)->values();

            $conductorData = [
                'id' => $programacion->conductor_id,
                'nombre' => $programacion->conductor?->nombre_completo ?? '—',
                'nombre_completo' => $programacion->conductor?->nombre_completo ?? '—',
                'dni' => $programacion->conductor?->dni ?? '—',
                'numero_documento' => $programacion->conductor?->dni ?? '—',
                'funcion' => $programacion->conductor?->funcion?->nombre ?? 'Conductor',
            ];

            $ayudantesData = $programacion->ayudantes->map(fn ($ayu) => [
                'id' => $ayu->id,
                'nombre' => $ayu->nombre_completo,
                'nombre_completo' => $ayu->nombre_completo,
                'dni' => $ayu->dni ?? '—',
                'numero_documento' => $ayu->dni ?? '—',
                'funcion' => $ayu->funcion?->nombre ?? 'Ayudante',
            ])->values();

            return response()->json([
                'id' => $programacion->id,
                'estado' => $programacion->estado,
                'programacion' => [
                    'id' => $programacion->id,
                    'estado' => $programacion->estado,
                    'fecha_inicio' => $programacion->fecha_inicio->format('Y-m-d'),
                    'fecha_termino' => $programacion->fecha_termino->format('Y-m-d'),
                ],
                'personal' => [
                    'conductor' => $conductorData,
                    'ayudantes' => $ayudantesData,
                ],
                'zona' => $programacion->zona?->nombre ?? ('Zona #'.$programacion->zona_id),
                'turno' => $programacion->turno ? ($programacion->turno->nombre.' ('.substr($programacion->turno->hora_inicio, 0, 5).' - '.substr($programacion->turno->hora_fin, 0, 5).')') : '—',
                'vehiculo' => ($programacion->vehiculo?->placa ?? '—').($programacion->vehiculo?->modelo ? ' - '.$programacion->vehiculo->modelo->nombre : ''),
                'vehiculo_placa' => $programacion->vehiculo?->placa ?? '—',
                'conductor' => $conductorData,
                'ayudantes' => $ayudantesData,
                'dias_semana' => is_array($programacion->dias_semana) ? implode(', ', $programacion->dias_semana) : $programacion->dias_semana,
                'periodo' => $programacion->fecha_inicio->format('d/m/Y').' al '.$programacion->fecha_termino->format('d/m/Y'),
                'fecha_inicio' => $programacion->fecha_inicio->format('Y-m-d'),
                'fecha_termino' => $programacion->fecha_termino->format('Y-m-d'),
                'grupo_nombre' => $programacion->grupo?->nombre ?? 'Sin grupo',
                'historial' => $historialFormateado,
                'detalle_dias' => $programacion->recorridos->map(fn ($dia) => [
                    'fecha' => $dia->fecha_ejecucion->format('d/m/Y'),
                    'dia' => ucfirst($dia->fecha_ejecucion->locale('es')->dayName),
                    'turno' => $dia->turno?->nombre ?? '—',
                    'vehiculo' => $dia->vehiculo?->placa ?? '—',
                    'estado' => $dia->estado,
                    'conductor' => $dia->conductor?->nombre_completo ?? '—',
                    'ayudantes' => $dia->ayudantes->pluck('nombre_completo')->implode(', ') ?: '—',
                ])->values(),
            ]);
        }

        return redirect()->route('panel.programaciones.index');
    }

    /**
     * Consulta los feriados activos que caen en el rango de fechas seleccionado.
     */
    public function feriadosEnRango(Request $request): JsonResponse
    {
        $inicio = (string) ($request->input('inicio') ?? $request->input('fecha_inicio'));
        $fin = (string) ($request->input('fin') ?? $request->input('fecha_termino'));

        if (! $inicio || ! $fin) {
            return response()->json([
                'feriados' => [],
                'texto' => 'Seleccione un rango de fechas.',
                'resumen' => 'Seleccione un rango de fechas.',
                'total' => 0,
            ]);
        }

        $feriados = Feriado::activosEntre($inicio, $fin)->map(fn (Feriado $f) => [
            'id' => $f->id,
            'fecha' => $f->fecha->format('Y-m-d'),
            'fecha_texto' => $f->fecha->format('d/m/Y'),
            'descripcion' => $f->descripcion,
            'nombre' => $f->descripcion,
        ]);

        $texto = $feriados->isEmpty()
            ? 'Sin feriados en el rango'
            : $feriados->map(fn ($f) => "{$f['fecha_texto']} ({$f['descripcion']})")->implode(', ');

        return response()->json([
            'feriados' => $feriados,
            'texto' => $texto,
            'resumen' => $texto,
            'total' => $feriados->count(),
        ]);
    }

    /**
     * Cambio individual: aplica la cesta de cambios (turno, vehículo o personal) a un solo día de la programación.
     * Los demás días quedan igual. Se valida ese día, la programación pasa a "reprogramado" y el historial
     * guarda el cambio con la fecha del día.
     */
    public function modificarCesta(Request $request, Programacion $programacion): JsonResponse
    {
        if ($error = $this->errorSiEstaFinalizada($programacion)) {
            return response()->json(['valido' => false, 'errores' => [$error]], 422);
        }

        /** @var Recorrido|null $dia */
        $dia = $programacion->recorridos()->with(['turno', 'vehiculo', 'conductor', 'ayudantes'])->find($request->input('recorrido_id'));

        if (! $dia) {
            return response()->json(['valido' => false, 'errores' => ['Elija el día de la programación que quiere modificar.']], 422);
        }

        $fecha = $dia->fecha_ejecucion->toDateString();

        if ($dia->estado !== 'pendiente') {
            return response()->json(['valido' => false, 'errores' => ['El día '.$dia->fecha_ejecucion->format('d/m/Y').' ya se inició o terminó: no se puede modificar.']], 422);
        }

        if ($fecha < now()->toDateString()) {
            return response()->json(['valido' => false, 'errores' => ['El día '.$dia->fecha_ejecucion->format('d/m/Y').' ya pasó: no se puede modificar.']], 422);
        }

        $cambios = (array) $request->input('cambios', []);
        if ($cambios === []) {
            return response()->json([
                'valido' => false,
                'errores' => ['La cesta de cambios está vacía. Agregue al menos un cambio antes de guardar.'],
            ], 422);
        }

        // Se parte de lo que tiene ese día y se le aplican los cambios de la cesta
        $nuevoTurnoId = (int) $dia->turno_id;
        $nuevoVehiculoId = (int) $dia->vehiculo_id;
        $nuevoConductorId = $dia->conductor_id ? (int) $dia->conductor_id : null;
        $nuevosAyudantesIds = $dia->ayudantes->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach ($cambios as $item) {
            $tipo = strtolower((string) ($item['tipo'] ?? ''));
            $nuevoId = ! empty($item['valor_nuevo_id']) ? (int) $item['valor_nuevo_id'] : null;

            if (! $nuevoId) {
                continue;
            }

            if ($tipo === 'turno') {
                $nuevoTurnoId = $nuevoId;
            } elseif ($tipo === 'vehiculo' || $tipo === 'vehículo') {
                $nuevoVehiculoId = $nuevoId;
            } elseif (strtolower((string) ($item['rol'] ?? '')) === 'conductor') {
                $nuevoConductorId = $nuevoId;
            } else {
                $indice = array_search((int) ($item['reemplazar_id'] ?? 0), $nuevosAyudantesIds, true);
                if ($indice !== false) {
                    $nuevosAyudantesIds[$indice] = $nuevoId;
                } else {
                    $nuevosAyudantesIds[] = $nuevoId;
                }
                $nuevosAyudantesIds = array_values(array_unique($nuevosAyudantesIds));
            }
        }

        $errores = [];

        if (! Turno::whereKey($nuevoTurnoId)->exists()) {
            $errores[] = 'El turno seleccionado no existe.';
        }

        if ($nuevoConductorId && in_array($nuevoConductorId, $nuevosAyudantesIds, true)) {
            $errores[] = 'El conductor no puede ser asignado también como ayudante.';
        }

        if ($nuevoConductorId && ! $this->tieneFuncion($nuevoConductorId, 'Conductor')) {
            $errores[] = 'El personal asignado como conductor no tiene la función de Conductor.';
        }

        foreach ($nuevosAyudantesIds as $ayudanteId) {
            if (! $this->tieneFuncion($ayudanteId, 'Ayudante')) {
                $errores[] = 'Uno o más de los ayudantes asignados no tienen la función de Ayudante.';
                break;
            }
        }

        $vehiculo = Vehiculo::find($nuevoVehiculoId);
        if (! $vehiculo || (! $vehiculo->estado && $dia->vehiculo_id !== $vehiculo->id)) {
            $errores[] = 'El vehículo seleccionado está inactivo.';
        }

        $personasTotal = ($nuevoConductorId ? 1 : 0) + count($nuevosAyudantesIds);
        if ($vehiculo && $personasTotal > $vehiculo->capacidad_ocupantes) {
            $errores[] = "El vehículo {$vehiculo->placa} solo admite {$vehiculo->capacidad_ocupantes} personas y se intentaron asignar {$personasTotal}.";
        }

        foreach ($this->problemasDePersonal($nuevoConductorId, $nuevosAyudantesIds, [$fecha]) as $problema) {
            $errores[] = $problema['mensaje'];
        }

        foreach ($this->choquesDelDia($dia, $nuevoTurnoId, $nuevoVehiculoId, $nuevoConductorId, $nuevosAyudantesIds) as $choque) {
            $errores[] = $choque;
        }

        $errores = array_values(array_unique($errores));

        if ($errores !== []) {
            return response()->json(['valido' => false, 'errores' => $errores], 422);
        }

        DB::transaction(function () use ($programacion, $dia, $fecha, $nuevoTurnoId, $nuevoVehiculoId, $nuevoConductorId, $nuevosAyudantesIds, $cambios) {
            $antes = $dia->resumenParaHistorial();

            $dia->update([
                'turno_id' => $nuevoTurnoId,
                'vehiculo_id' => $nuevoVehiculoId,
                'conductor_id' => $nuevoConductorId,
                'ayudantes_finales' => $nuevosAyudantesIds,
            ]);

            $diferencias = Programacion::diferencias($antes, $dia->resumenParaHistorial());

            // Cada cambio guarda su motivo junto al campo que modificó
            foreach ($cambios as $c) {
                $tipo = strtolower((string) ($c['tipo'] ?? ''));
                $rol = strtolower((string) ($c['rol'] ?? ''));
                $campo = match (true) {
                    $tipo === 'turno' => 'Turno',
                    $tipo === 'vehiculo' || $tipo === 'vehículo' => 'Vehículo',
                    $rol === 'conductor' => 'Conductor',
                    default => 'Ayudantes',
                };

                if (isset($diferencias[$campo])) {
                    $diferencias[$campo]['motivo'] = trim(($c['motivo_predefinido'] ?? '').' '.($c['motivo_detalle'] ?? ''));
                }
            }

            $resumenMotivos = collect($cambios)->map(function ($c) {
                $tipo = ucfirst($c['tipo'] ?? 'Cambio');
                $detalle = ! empty($c['motivo_detalle']) ? " - {$c['motivo_detalle']}" : '';

                return "{$tipo}: ".($c['motivo_predefinido'] ?? 'Imprevistos').$detalle;
            })->implode('; ');

            $programacion->update(['estado' => Programacion::ESTADO_REPROGRAMADO]);
            $programacion->registrarHistorial(
                'modificada',
                Str::limit('Cambio del día '.$dia->fecha_ejecucion->format('d/m/Y').'. '.$resumenMotivos, 255),
                $diferencias,
                $fecha,
            );
        });

        return response()->json([
            'valido' => true,
            'success' => true,
            'estado' => Programacion::ESTADO_REPROGRAMADO,
            'mensaje' => 'El día '.$dia->fecha_ejecucion->format('d/m/Y').' se actualizó correctamente. Los demás días quedan igual.',
        ]);
    }

    /**
     * Choques de un solo día: otros días de recolección de esa misma fecha y turno (de cualquier programación)
     * que ya usan ese vehículo o a alguna de esas personas. Se mira el detalle día por día, que tiene su propio
     * turno, vehículo y personal.
     *
     * @param  array<int, int>  $ayudanteIds
     * @return array<int, string>
     */
    private function choquesDelDia(Recorrido $dia, int $turnoId, int $vehiculoId, ?int $conductorId, array $ayudanteIds): array
    {
        $otros = Recorrido::with('ayudantes')
            ->where('id', '!=', $dia->id)
            ->whereDate('fecha_ejecucion', $dia->fecha_ejecucion->toDateString())
            ->where('turno_id', $turnoId)
            ->where('estado', '!=', 'cancelado')
            ->get();

        $choques = [];

        foreach ($otros as $otro) {
            $ocupados = $otro->ayudantes->pluck('id')->push($otro->conductor_id)->filter()->map(fn ($id) => (int) $id)->all();

            if ((int) $otro->vehiculo_id === $vehiculoId) {
                $choques[] = "El vehículo ya está asignado ese día y turno a la programación #{$otro->programacion_id}.";
            }

            foreach (array_filter([$conductorId, ...$ayudanteIds]) as $personalId) {
                if (in_array((int) $personalId, $ocupados, true)) {
                    $choques[] = $this->nombreDe($personalId).": ya está asignado ese día y turno a la programación #{$otro->programacion_id}.";
                }
            }
        }

        return $choques;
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

        DB::transaction(function () use ($programacion, $datos, $ayudantes) {
            $programacion->update($datos);
            $programacion->ayudantes()->sync($ayudantes);
            $programacion->generarDias(now()->toDateString());
        });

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

        DB::transaction(function () use ($programacion) {
            $programacion->update(['estado' => Programacion::ESTADO_FINALIZADA]);

            // Los días que faltaban ya no se van a recorrer
            $programacion->recorridos()->where('estado', 'pendiente')
                ->whereDate('fecha_ejecucion', '>=', now()->toDateString())
                ->get()->each->delete();

            $programacion->registrarHistorial('finalizada', 'Programación finalizada.');
        });

        return redirect()->route('panel.programaciones.index')->with('exito', 'Programación finalizada correctamente.');
    }

    /**
     * Historial de cambios de la programación, del más reciente al más antiguo.
     */
    public function historial(Programacion $programacion): JsonResponse
    {
        return response()->json($programacion->historial->map(fn ($registro) => [
            'accion' => $registro->accion,
            'dia' => $registro->fecha?->format('d/m/Y'),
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
        $fechas = $this->fechasQueCambian($programacion, $this->diasEfectivos($inicio, $fin, $dias));
        $conductorId = $request->filled('conductor_id') ? (int) $request->input('conductor_id') : null;
        $ayudanteIds = array_values(array_filter(array_map('intval', (array) $request->input('ayudantes', []))));

        if ($fechas === [] || ! $request->filled('turno_id')) {
            return [];
        }

        $problemas = $this->problemasDePersonal($conductorId, $ayudanteIds, $fechas);

        // También se sugiere reemplazo para quien ya está en otra programación del mismo turno y días
        $enOtraProgramacion = $this->personalOcupadoEnDias($request->input('turno_id'), $fechas, $programacion ? [$programacion->id] : []);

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
     * Actualización masiva de Turno o Vehículo para múltiples programaciones. Solo cambian la
     * cabecera y los días pendientes desde hoy; los días ya realizados se conservan.
     */
    public function actualizacionMasiva(Request $request): RedirectResponse
    {
        $validador = Validator::make($request->all(), [
            'programacion_ids' => ['required', 'array', 'min:1'],
            'programacion_ids.*' => ['required', 'exists:programaciones,id'],
            'turno_id' => ['nullable', 'exists:turnos,id'],
            'vehiculo_id' => ['nullable', 'exists:vehicle,id'],
        ], [
            'programacion_ids.required' => 'Debe seleccionar al menos una programación de la tabla.',
            'programacion_ids.min' => 'Debe seleccionar al menos una programación de la tabla.',
        ]);

        // Los errores van en su propia clave para mostrarlos en la página sin reabrir el modal de crear/editar
        if ($validador->fails()) {
            return back()->withErrors(['edicion_masiva' => $validador->errors()->all()]);
        }

        $datos = $validador->validated();

        if (empty($datos['turno_id']) && empty($datos['vehiculo_id'])) {
            return back()->withErrors(['edicion_masiva' => 'Debe seleccionar al menos un campo a modificar (Turno o Vehículo).']);
        }

        $campos = array_filter([
            'turno_id' => $datos['turno_id'] ?? null,
            'vehiculo_id' => $datos['vehiculo_id'] ?? null,
        ]);

        $seleccionadas = Programacion::with(['ayudantes', 'recorridos'])->whereIn('id', $datos['programacion_ids'])->get();
        $problemas = $this->problemasDeActualizacionMasiva($seleccionadas, $campos);

        if ($problemas !== []) {
            return back()->withErrors(['edicion_masiva' => $problemas]);
        }

        $modificadas = 0;

        DB::transaction(function () use ($seleccionadas, $campos, &$modificadas) {
            /** @var Programacion $programacion */
            foreach ($seleccionadas as $programacion) {
                $antes = $programacion->resumenParaHistorial();
                $programacion->update($campos);
                $programacion->generarDias(now()->toDateString());
                $cambiosDeLaProgramacion = Programacion::diferencias($antes, $programacion->resumenParaHistorial());

                // Igual que en la cesta de cambios: si algo cambió, la programación queda Reprogramada
                if ($cambiosDeLaProgramacion !== []) {
                    $programacion->update(['estado' => Programacion::ESTADO_REPROGRAMADO]);
                    $programacion->registrarHistorial('modificada', 'Reprogramación masiva (días pendientes desde hoy).', $cambiosDeLaProgramacion);
                    $modificadas++;
                }
            }
        });

        $mensaje = $modificadas === 0
            ? 'No hubo cambios: las programaciones seleccionadas ya tenían ese turno y vehículo.'
            : "Se reprogramaron {$modificadas} programaciones; sus días pendientes desde hoy ya tienen los nuevos datos.";

        return redirect()->route('panel.programaciones.index')->with('exito', $mensaje);
    }

    /**
     * Valida la disponibilidad para la creación masiva de programaciones a partir de grupos de personal.
     */
    public function validarMasiva(Request $request): JsonResponse
    {
        // Solo cuentan los grupos marcados (grupo_ids): las tarjetas envían su personal aunque no estén marcadas
        $reglas = [
            'fecha_inicio' => ['required', 'date', 'after_or_equal:today'],
            'fecha_termino' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'grupo_ids' => ['required', 'array', 'min:1'],
            'grupo_ids.*' => ['required', 'integer', 'exists:grupos_personal,id'],
        ];

        $mensajes = [
            'grupo_ids.required' => 'Debe seleccionar al menos un grupo de personal.',
            'grupo_ids.min' => 'Debe seleccionar al menos un grupo de personal.',
            'fecha_inicio.after_or_equal' => 'La fecha de inicio no puede ser anterior a hoy.',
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
        $gruposInput = (array) $request->input('grupos', []);

        $grupos = GrupoPersonal::with(['ayudantes', 'turno', 'zona', 'vehiculo', 'conductor'])
            ->whereIn('id', $grupoIds)
            ->get();

        $errores = [];
        $resumenGrupos = [];
        $feriadosTodos = [];
        $sugerencias = [];
        $gruposEfectivos = [];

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

            [$conductorId, $ayudanteIds] = $this->personalDelGrupo($grupo, $gruposInput);

            // Personal que eliminaron o desactivaron después de ponerlo en el grupo
            $eliminados = [];

            foreach (Personal::withTrashed()->whereIn('id', array_filter([$conductorId, ...$ayudanteIds]))->get() as $persona) {
                if ($persona->trashed()) {
                    $eliminados[] = $persona->id;
                    $errores[] = "{$prefijo}: {$persona->nombre_legible} fue eliminado del personal. Cámbialo en el grupo.";
                } elseif (! $persona->activo) {
                    $errores[] = "{$prefijo}: {$persona->nombre_legible} está inactivo. Cámbialo en el grupo o actívalo.";
                }
            }

            if (count($ayudanteIds) !== count(array_unique($ayudanteIds))) {
                $errores[] = "{$prefijo}: Un mismo ayudante está elegido más de una vez.";
            }

            $personasTotal = ($conductorId ? 1 : 0) + count($ayudanteIds);

            if ($grupo->vehiculo && $personasTotal > $grupo->vehiculo->capacidad_ocupantes) {
                $errores[] = "{$prefijo}: El vehículo {$grupo->vehiculo->placa} solo admite {$grupo->vehiculo->capacidad_ocupantes} personas y el grupo tiene {$personasTotal}.";
            }

            if ($conductorId && in_array((int) $conductorId, array_map('intval', $ayudanteIds), true)) {
                $errores[] = "{$prefijo}: El conductor no puede repetirse como ayudante.";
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

            if ($conductorId) {
                if (! in_array($conductorId, $eliminados) && ! $this->tieneFuncion($conductorId, 'Conductor')) {
                    $errores[] = "{$prefijo}: El conductor asignado no tiene la función de Conductor.";
                }
            } else {
                $errores[] = "{$prefijo}: No tiene conductor asignado.";
            }

            if ($ayudanteIds === []) {
                $errores[] = "{$prefijo}: No tiene ayudantes asignados.";
            }

            foreach ($ayudanteIds as $ayudanteId) {
                if (! in_array($ayudanteId, $eliminados) && ! $this->tieneFuncion($ayudanteId, 'Ayudante')) {
                    $errores[] = "{$prefijo}: Uno o más ayudantes no tienen la función de Ayudante.";
                    break;
                }
            }

            // Disponibilidad de personal: contratos y vacaciones
            $problemasPersonal = $this->problemasDePersonal($conductorId, $ayudanteIds, $fechasEfectivas);
            foreach ($problemasPersonal as $problema) {
                $errores[] = "{$prefijo}: {$problema['mensaje']}";
            }

            // Si hay problemas en el personal, calcular sugerencias de reemplazo
            if ($problemasPersonal !== [] && $grupo->turno_id) {
                $sugs = $this->sugerirReemplazos(
                    $problemasPersonal,
                    array_filter([$conductorId, ...$ayudanteIds]),
                    $fechasEfectivas,
                    (int) $grupo->turno_id,
                    null
                );

                foreach ($sugs as $s) {
                    $sugerencias[] = [
                        'grupo_id' => $grupo->id,
                        'grupo_nombre' => $grupo->nombre,
                        'rol' => $s['rol'],
                        'reemplazar_id' => $s['reemplazar_id'],
                        'por_id' => $s['por_id'],
                        'texto' => "«{$grupo->nombre}»: {$s['texto']}",
                    ];
                }
            }

            // Validar choques contra lo ya programado, día por día
            foreach ($this->choquesConLoProgramado($grupo->turno_id, $fechasEfectivas, $grupo->vehiculo_id, $conductorId, $ayudanteIds) as [, $mensaje]) {
                $errores[] = "{$prefijo}: {$mensaje}";
            }

            $resumenGrupos[] = [
                'id' => $grupo->id,
                'nombre' => $grupo->nombre,
                'dias_efectivos' => count($fechasEfectivas),
            ];

            $gruposEfectivos[] = [
                'id' => $grupo->id,
                'nombre' => $grupo->nombre,
                'turno_id' => (int) $grupo->turno_id,
                'vehiculo_id' => (int) $grupo->vehiculo_id,
                'vehiculo_placa' => $grupo->vehiculo?->placa,
                'conductor_id' => $conductorId,
                'ayudante_ids' => $ayudanteIds,
                'fechas' => $fechasEfectivas,
            ];
        }

        // 2. Validar colisiones entre los grupos seleccionados del lote
        $totalSeleccionados = count($gruposEfectivos);
        for ($i = 0; $i < $totalSeleccionados; $i++) {
            for ($j = $i + 1; $j < $totalSeleccionados; $j++) {
                $g1 = $gruposEfectivos[$i];
                $g2 = $gruposEfectivos[$j];

                if ($g1['turno_id'] === $g2['turno_id'] && array_intersect($g1['fechas'], $g2['fechas']) !== []) {
                    if ($g1['vehiculo_id'] === $g2['vehiculo_id']) {
                        $errores[] = "Conflicto entre «{$g1['nombre']}» y «{$g2['nombre']}»: Comparten el mismo vehículo ({$g1['vehiculo_placa']}) en el mismo turno.";
                    }
                    // Una persona no puede estar en dos grupos el mismo día y turno, sea como conductor o ayudante
                    $compartidos = array_intersect(
                        array_filter([$g1['conductor_id'], ...$g1['ayudante_ids']]),
                        array_filter([$g2['conductor_id'], ...$g2['ayudante_ids']]),
                    );
                    foreach ($compartidos as $compId) {
                        $errores[] = "Conflicto entre «{$g1['nombre']}» y «{$g2['nombre']}»: {$this->nombreDe($compId)} está en ambos grupos en el mismo turno y fechas.";
                    }
                }
            }
        }

        $errores = array_values(array_unique($errores));

        return response()->json([
            'valido' => $errores === [],
            'errores' => $errores,
            'conflictos' => $errores,
            'sugerencias' => $sugerencias,
            'total_grupos' => $grupos->count(),
            'resumen' => $resumenGrupos,
            'feriados_excluidos' => array_values($feriadosTodos),
        ]);
    }

    /**
     * Creación masiva de programaciones a partir de los grupos de personal seleccionados.
     */
    public function generacionMasiva(Request $request): RedirectResponse|JsonResponse
    {
        $validacion = $this->validarMasiva($request);
        $resultado = $validacion->getData(true);

        if (! ($resultado['valido'] ?? false)) {
            $errores = $resultado['errores'] ?? ['Error de validación masiva.'];

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'valido' => false,
                    'errores' => $errores,
                ], 422);
            }

            return back()->with('error', 'No se pudieron generar las programaciones: '.implode(' ', array_slice($errores, 0, 2)));
        }

        $inicio = (string) $request->input('fecha_inicio');
        $fin = (string) $request->input('fecha_termino');
        $grupoIds = array_map('intval', (array) $request->input('grupo_ids'));
        $gruposInput = (array) $request->input('grupos', []);

        $grupos = GrupoPersonal::with('ayudantes')->whereIn('id', $grupoIds)->get();
        $creadas = 0;
        $diasCreados = 0;

        DB::transaction(function () use ($grupos, $gruposInput, $inicio, $fin, &$creadas, &$diasCreados) {
            foreach ($grupos as $grupo) {
                [$conductorId, $ayudanteIds] = $this->personalDelGrupo($grupo, $gruposInput);

                $programacion = Programacion::create([
                    'zona_id' => $grupo->zona_id,
                    'vehiculo_id' => $grupo->vehiculo_id,
                    'conductor_id' => $conductorId,
                    'turno_id' => $grupo->turno_id,
                    'dias_semana' => $grupo->dias_semana,
                    'fecha_inicio' => $inicio,
                    'fecha_termino' => $fin,
                    'grupo_personal_id' => $grupo->id,
                    'estado' => Programacion::ESTADO_PENDIENTE,
                ]);

                $programacion->ayudantes()->sync($ayudanteIds);
                $programacion->generarDias();

                $resumen = $programacion->resumenParaHistorial();
                $programacion->registrarHistorial(
                    'creada',
                    "Creada en programación masiva a partir del grupo «{$grupo->nombre}».",
                    Programacion::diferencias([], $resumen),
                );

                $creadas++;
                $diasCreados += $programacion->recorridos()->count();
            }
        });

        $mensaje = "Se crearon {$creadas} programaciones con {$diasCreados} días de recolección en total.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'valido' => true,
                'success' => true,
                'mensaje' => $mensaje,
                'total_creadas' => $creadas,
                'total_dias' => $diasCreados,
            ]);
        }

        return redirect()->route('panel.programaciones.index')->with('exito', $mensaje);
    }

    /**
     * Eliminación de programación con validación defensiva de recorridos.
     */
    public function destroy(Programacion $programacion): RedirectResponse
    {
        if ($error = $this->errorSiEstaFinalizada($programacion)) {
            return back()->with('error', $error);
        }

        if ($programacion->recorridos()->where('estado', '!=', 'pendiente')->exists()) {
            return back()->with('error', 'No se puede eliminar una programación que tiene recorridos iniciados o completados.');
        }

        DB::transaction(function () use ($programacion) {
            $programacion->recorridos()->get()->each->delete();
            $programacion->ayudantes()->detach();
            $programacion->delete();
        });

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

        // Al crear no se permiten fechas pasadas; al editar, una programación ya iniciada conserva su fecha de inicio
        if (! $programacion) {
            $reglas['fecha_inicio'][] = 'after_or_equal:today';
        }

        $mensajes = [
            'fecha_inicio.after_or_equal' => 'La fecha de inicio no puede ser anterior a hoy.',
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

            // Igual con la zona: una inactiva no se usa para programar (salvo que la programación ya fuera de ella)
            $zona = Zona::find($request->input('zona_id'));

            if ($zona && ! $zona->estado && $programacion?->zona_id !== $zona->id) {
                $validador->errors()->add('zona_id', 'La zona seleccionada está inactiva.');
            }

            // Con grupo, la zona es la del grupo y no se cambia (al editar se respeta la que ya tenía la programación)
            if ($grupo && $zona && $zona->id !== $grupo->zona_id && $programacion?->zona_id !== $zona->id) {
                $validador->errors()->add('zona_id', "La zona debe ser la del grupo «{$grupo->nombre}». Para usar otra zona, programa sin grupo.");
            }

            // Igual con el turno y el vehículo: vienen del grupo (al editar se respetan los que ya tenía la programación)
            $turnoElegido = (int) $request->input('turno_id');

            if ($grupo && $turnoElegido && $turnoElegido !== $grupo->turno_id && $programacion?->turno_id !== $turnoElegido) {
                $validador->errors()->add('turno_id', "El turno debe ser el del grupo «{$grupo->nombre}». Para usar otro turno, programa sin grupo.");
            }

            $vehiculoElegido = (int) $request->input('vehiculo_id');

            if ($grupo && $vehiculoElegido && $vehiculoElegido !== $grupo->vehiculo_id && $programacion?->vehiculo_id !== $vehiculoElegido) {
                $validador->errors()->add('vehiculo_id', "El vehículo debe ser el del grupo «{$grupo->nombre}». Para usar otro vehículo, programa sin grupo.");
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

            $fechasQueCambian = $this->fechasQueCambian($programacion, $fechasDeRecoleccion);

            // 2. Personal con contrato vigente y sin vacaciones aprobadas en los días de recolección: se nombra a la
            // persona y las fechas afectadas
            foreach ($this->problemasDePersonal($conductorId ? (int) $conductorId : null, array_map('intval', $ayudantesValidos), $fechasQueCambian) as $problema) {
                $validador->errors()->add($problema['campo'], $problema['mensaje']);
            }

            // 3. Unicidad Compuesta: no coincidir en Vehículo, Conductor ni Ayudantes el mismo turno y día (día por día)
            foreach ($this->choquesConLoProgramado($turnoId, $fechasQueCambian, $vehiculoId, $conductorId, $ayudantes, $programacion ? [$programacion->id] : []) as [$campo, $mensaje]) {
                $validador->errors()->add($campo, $mensaje);
            }
        });

        return $validador;
    }

    private function tieneFuncion(mixed $personalId, string $funcion): bool
    {
        return Personal::whereKey($personalId)->whereHas('funcion', fn ($q) => $q->where('nombre', $funcion))->exists();
    }

    /**
     * Choques con lo que ya está programado, mirado día por día: cada día tiene su propio turno, vehículo y
     * personal, que un cambio individual o masivo pudo cambiar. Como antes, el vehículo choca si ya trabaja en
     * ese turno dentro del rango de fechas, y una persona choca si ya trabaja en ese turno alguno de esos días.
     *
     * @param  array<int, string>  $fechas  días de recolección (Y-m-d)
     * @param  array<int, mixed>  $ayudantes
     * @param  array<int, int>  $exceptoIds  programaciones que no cuentan (la que se está editando)
     * @return array<int, array{0: string, 1: string}> pares [campo, mensaje]
     */
    private function choquesConLoProgramado(mixed $turnoId, array $fechas, mixed $vehiculoId, mixed $conductorId, array $ayudantes, array $exceptoIds = []): array
    {
        if ($fechas === [] || ! $turnoId) {
            return [];
        }

        $choques = [];

        $vehiculoOcupado = $vehiculoId && $this->diasDelTurno($turnoId, min($fechas), max($fechas), $exceptoIds)
            ->contains(fn (Recorrido $dia) => (int) $dia->vehiculo_id === (int) $vehiculoId);

        if ($vehiculoOcupado) {
            $choques[] = ['vehiculo_id', 'El vehículo ya está asignado a otra programación en el mismo turno con fechas superpuestas.'];
        }

        $ocupados = $this->personalOcupadoEnDias($turnoId, $fechas, $exceptoIds);

        if ($conductorId && in_array((int) $conductorId, $ocupados, true)) {
            $choques[] = ['conductor_id', $this->nombreDe($conductorId).': ya tiene una asignación en este turno con fechas superpuestas.'];
        }

        foreach (array_filter($ayudantes) as $ayudanteId) {
            if (in_array((int) $ayudanteId, $ocupados, true)) {
                $choques[] = ['ayudantes', $this->nombreDe($ayudanteId).': ya está asignado a otra programación en el mismo turno con fechas superpuestas.'];
            }
        }

        return $choques;
    }

    /**
     * Personal (conductor o ayudante) que ya trabaja en ese turno alguno de esos días, según el detalle día por día.
     *
     * @param  array<int, string>  $fechas
     * @param  array<int, int>  $exceptoIds  programaciones que no cuentan
     * @return list<int>
     */
    private function personalOcupadoEnDias(mixed $turnoId, array $fechas, array $exceptoIds = []): array
    {
        if ($fechas === [] || ! $turnoId) {
            return [];
        }

        return $this->diasDelTurno($turnoId, min($fechas), max($fechas), $exceptoIds)
            ->filter(fn (Recorrido $dia) => in_array($dia->fecha_ejecucion->toDateString(), $fechas, true))
            ->flatMap(fn (Recorrido $dia) => [$dia->conductor_id, ...$dia->ayudantes->pluck('id')->all()])
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Días (recorridos no cancelados de programaciones no finalizadas) de ese turno entre dos fechas.
     *
     * @param  array<int, int>  $exceptoIds  programaciones que no cuentan
     * @return EloquentCollection<int, Recorrido>
     */
    private function diasDelTurno(mixed $turnoId, string $desde, string $hasta, array $exceptoIds = []): EloquentCollection
    {
        return Recorrido::with('ayudantes')
            ->where('turno_id', $turnoId)
            ->where('estado', '!=', 'cancelado')
            ->whereDate('fecha_ejecucion', '>=', $desde)
            ->whereDate('fecha_ejecucion', '<=', $hasta)
            ->whereNotIn('programacion_id', $exceptoIds)
            ->whereHas('programacion', fn ($consulta) => $consulta->where('estado', '!=', Programacion::ESTADO_FINALIZADA))
            ->get();
    }

    /**
     * Qué recursos (vehículo, conductor, ayudantes) de una asignación ya están usados por otra programación
     * del mismo turno con fechas superpuestas. El llamador filtra turno y fechas. Cada persona se nombra.
     *
     * @param  array<int, mixed>  $ayudantes
     * @return array<int, array{0: string, 1: string}> pares [campo, mensaje]
     */
    private function choques(mixed $vehiculoId, mixed $conductorId, array $ayudantes, Programacion $existente, bool $diasCruzan = true): array
    {
        $choques = [];

        if ($vehiculoId && (int) $existente->vehiculo_id === (int) $vehiculoId) {
            $choques[] = ['vehiculo_id', 'El vehículo ya está asignado a otra programación en el mismo turno con fechas superpuestas.'];
        }

        if ($diasCruzan) {
            if (
                $conductorId && ((int) $existente->conductor_id === (int) $conductorId
                    || $existente->ayudantes->contains('id', (int) $conductorId))
            ) {
                $choques[] = ['conductor_id', $this->nombreDe($conductorId).': ya tiene una asignación en este turno con fechas superpuestas.'];
            }

            foreach (array_filter($ayudantes) as $ayudanteId) {
                if (
                    (int) $existente->conductor_id === (int) $ayudanteId
                    || $existente->ayudantes->contains('id', (int) $ayudanteId)
                ) {
                    $choques[] = ['ayudantes', $this->nombreDe($ayudanteId).': ya está asignado a otra programación en el mismo turno con fechas superpuestas.'];
                }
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
    private function sugerirReemplazos(array $problemas, array $asignados, array $fechas, int $turnoId, ?Programacion $programacion): array
    {
        $ocupados = $this->personalOcupadoEnDias($turnoId, $fechas, $programacion ? [$programacion->id] : []);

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
        $hoy = now()->toDateString();

        if (isset($cambios['vehiculo_id']) && ! Vehiculo::whereKey($cambios['vehiculo_id'])->where('estado', true)->exists()) {
            $problemas[] = 'El vehículo seleccionado está inactivo.';
        }

        // Cómo quedaría cada seleccionada después del cambio (sin guardar todavía)
        $resultantes = $seleccionadas->map(function (Programacion $original) use ($cambios) {
            $copia = $original->replicate()->fill($cambios);
            $copia->id = $original->id;
            $copia->setRelation('ayudantes', $original->ayudantes);
            $copia->setRelation('recorridos', $original->recorridos);

            return $copia;
        });

        foreach ($resultantes as $nueva) {
            $prefijo = "Programación #{$nueva->id}";

            if ($nueva->estado === Programacion::ESTADO_FINALIZADA) {
                $problemas[] = "{$prefijo}: está finalizada y no se puede modificar.";

                continue;
            }

            // Solo cambian los días pendientes desde hoy: ahí es donde no debe haber choques
            if ($nueva->recorridos->isEmpty()) {
                $fechasQueCambian = array_values(array_filter(
                    $this->diasEfectivos(
                        $nueva->fecha_inicio->toDateString(),
                        $nueva->fecha_termino->toDateString(),
                        (array) $nueva->dias_semana,
                    ),
                    fn (string $fecha) => $fecha >= $hoy
                ));
            } else {
                $fechasQueCambian = $nueva->recorridos
                    ->where('estado', 'pendiente')
                    ->map(fn (Recorrido $dia) => $dia->fecha_ejecucion->toDateString())
                    ->filter(fn (string $fecha) => $fecha >= $hoy)
                    ->values()
                    ->all();
            }

            if ($fechasQueCambian === []) {
                $problemas[] = "{$prefijo}: no tiene días pendientes desde hoy, no hay nada que modificar.";

                continue;
            }

            $ayudantes = $nueva->ayudantes->pluck('id')->all();
            $vehiculo = Vehiculo::find($nueva->vehiculo_id);
            $personas = count($ayudantes) + ($nueva->conductor_id ? 1 : 0);

            if ($vehiculo && $personas > $vehiculo->capacidad_ocupantes) {
                $problemas[] = "{$prefijo}: el vehículo {$vehiculo->placa} solo admite {$vehiculo->capacidad_ocupantes} personas y la programación tiene {$personas}.";
            }

            $otras = $this->programacionesQueCruzan($nueva->turno_id, $fechasQueCambian, $seleccionadas->pluck('id')->all());
            $otrasSeleccionadas = $resultantes->where('id', '!=', $nueva->id)->where('turno_id', $nueva->turno_id);

            foreach ($otras->concat($otrasSeleccionadas) as $existente) {
                if (array_intersect($fechasQueCambian, $this->fechasDeTrabajo($existente)) === []) {
                    continue;
                }

                foreach ($this->choques($nueva->vehiculo_id, $nueva->conductor_id, $ayudantes, $existente) as [, $mensaje]) {
                    $problemas[] = "{$prefijo} (con #{$existente->id}): {$mensaje}";
                }
            }
        }

        return array_values(array_unique($problemas));
    }

    /**
     * Conductor y ayudantes con los que se programará un grupo en la creación masiva: exactamente lo que quedó
     * en su tarjeta (un select vacío es "sin conductor" o "sin ese ayudante", y la validación lo avisa) o, si la
     * tarjeta no se envió, lo que tiene el grupo. Los repetidos se conservan para que la validación los detecte.
     *
     * @param  array<int|string, mixed>  $gruposInput
     * @return array{0: ?int, 1: array<int, int>}
     */
    private function personalDelGrupo(GrupoPersonal $grupo, array $gruposInput): array
    {
        if (! isset($gruposInput[$grupo->id])) {
            return [$grupo->conductor_id, $grupo->ayudantes->pluck('id')->all()];
        }

        $tarjeta = (array) $gruposInput[$grupo->id];
        $conductorId = empty($tarjeta['conductor_id']) ? null : (int) $tarjeta['conductor_id'];
        $ayudanteIds = array_values(array_map('intval', array_filter((array) ($tarjeta['ayudantes'] ?? []))));

        return [$conductorId, $ayudanteIds];
    }

    /**
     * Fechas en que trabaja una programación según su detalle día por día (sin los días cancelados).
     * Si todavía no tiene detalle, se calculan con su rango y sus días de la semana.
     *
     * @return array<int, string>
     */
    private function fechasDeTrabajo(Programacion $programacion): array
    {
        if ($programacion->recorridos->isEmpty()) {
            return $this->diasEfectivos(
                $programacion->fecha_inicio->toDateString(),
                $programacion->fecha_termino->toDateString(),
                (array) $programacion->dias_semana,
            );
        }

        return $programacion->recorridos
            ->where('estado', '!=', 'cancelado')
            ->map(fn (Recorrido $dia) => $dia->fecha_ejecucion->toDateString())
            ->values()
            ->all();
    }

    /**
     * Fechas que se van a guardar: al crear, todas; al editar, solo desde hoy, porque los días
     * anteriores ya pasaron y no se rehacen.
     *
     * @param  array<int, string>  $fechas
     * @return array<int, string>
     */
    private function fechasQueCambian(?Programacion $programacion, array $fechas): array
    {
        if (! $programacion) {
            return $fechas;
        }

        $hoy = now()->toDateString();

        return array_values(array_filter($fechas, fn (string $fecha) => $fecha >= $hoy));
    }

    /**
     * Programaciones activas del turno que trabajan en alguna de esas fechas, según su detalle día por día.
     *
     * @param  array<int, string>  $fechas
     * @param  array<int, int>  $exceptoIds
     * @return EloquentCollection<int, Programacion>
     */
    private function programacionesQueCruzan(mixed $turnoId, array $fechas, array $exceptoIds = []): EloquentCollection
    {
        if ($fechas === []) {
            return new EloquentCollection;
        }

        return Programacion::with(['ayudantes', 'recorridos'])
            ->where('estado', '!=', Programacion::ESTADO_FINALIZADA)
            ->where('turno_id', $turnoId)
            ->whereDate('fecha_inicio', '<=', max($fechas))
            ->whereDate('fecha_termino', '>=', min($fechas))
            ->whereNotIn('id', $exceptoIds)
            ->get();
    }
}
