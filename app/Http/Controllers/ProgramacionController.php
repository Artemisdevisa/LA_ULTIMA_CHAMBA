<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Feriado;
use App\Models\GrupoPersonal;
use App\Models\HistorialProgramacion;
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
     * Opciones del filtro Estado: los estados del recorrido (el día) y "reprogramado" (el día tuvo un cambio).
     *
     * @var list<string>
     */
    private const ESTADOS_DEL_DIA = ['pendiente', 'en_curso', 'completado', 'cancelado', 'reprogramado'];

    /**
     * Listado principal de programaciones y catálogos iniciales.
     */
    public function index(Request $request): View
    {
        // El estado se filtra más abajo, día por día (un día puede estar Reprogramado y el siguiente no)
        [$filtradas, $filtros, $erroresDeFiltro] = $this->programacionesFiltradas($request, filtrarEstado: false);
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
        $diasReprogramados = $this->diasReprogramados($lineas->pluck('programacion_id')->unique()->all());
        $filas = $lineas
            ->map(fn (Recorrido $linea, int $indice): object => $this->filaDeLaTabla(
                $linea,
                $lineas[$indice - 1] ?? null,
                isset($diasReprogramados[$linea->programacion_id.'|'.$linea->fecha_ejecucion->toDateString()]),
            ))
            ->when($filtros['estado'], fn ($filas, $estado) => $estado === 'reprogramado'
                ? $filas->where('reprogramado', true)
                : $filas->where('estado_clave', $estado))
            ->values();
        $hayFiltros = collect($filtros)->filter()->isNotEmpty();

        /** @var Collection<int, Programacion> $programaciones */
        $programaciones = $lineas->pluck('programacion')->unique('id')->values();

        /** @var Collection<int, Vehiculo> $vehiculos */
        $vehiculos = Vehiculo::where('estado', true)->with('modelo')->orderBy('placa')->get();
        $hoy = now()->toDateString();
        $tiposContratados = Contrato::TIPOS;

        // Catálogos: personal con contrato vigente. Quien tiene vacaciones aprobadas no se oculta: se muestra con
        // el aviso, y al guardar se valida día por día contra los días de recolección.
        /** @var Collection<int, Personal> $conductores */
        $conductores = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Conductor'))
            ->conContratoVigente($hoy, null, $tiposContratados)
            ->ordenado()->get();

        /** @var Collection<int, Personal> $ayudantes */
        $ayudantes = Personal::whereHas('funcion', fn ($q) => $q->where('nombre', 'Ayudante'))
            ->conContratoVigente($hoy, null, $tiposContratados)
            ->ordenado()->get();

        $avisosVacaciones = Vacacion::avisosPorPersona($hoy);

        /** @var Collection<int, Turno> $turnos */
        $turnos = Turno::orderBy('hora_inicio')->get();
        // Solo grupos activos: un grupo inactivo no se usa para programar
        /** @var Collection<int, GrupoPersonal> $grupos */
        $grupos = GrupoPersonal::with(['ayudantes', 'turno', 'zona', 'vehiculo', 'conductor'])
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();
        // Zonas activas, más las de las programaciones listadas (para poder filtrar por ellas)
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

        // Tarjetas de la Programación Masiva: una por grupo
        $tarjetasMasiva = $grupos->map(fn (GrupoPersonal $grupo): array => $this->tarjetaDeGrupo($grupo));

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
     * Días que tuvieron un cambio de turno, vehículo o personal (cambio individual, cambio masivo o
     * intercambio del Dashboard), según el historial de cada día.
     *
     * @param  array<int, int>  $programacionIds
     * @return array<string, true> claves "programacion_id|Y-m-d"
     */
    private function diasReprogramados(array $programacionIds): array
    {
        $camposQueReprograman = ['Turno', 'Vehículo', 'Conductor', 'Ayudantes'];

        return HistorialProgramacion::whereIn('programacion_id', $programacionIds)
            ->whereNotNull('fecha')
            ->get(['programacion_id', 'fecha', 'cambios'])
            ->filter(fn (HistorialProgramacion $registro) => array_intersect(array_keys($registro->cambios ?? []), $camposQueReprograman) !== [])
            ->mapWithKeys(fn (HistorialProgramacion $registro) => [$registro->programacion_id.'|'.$registro->fecha->toDateString() => true])
            ->all();
    }

    /**
     * Una fila de la tabla (un día de una programación) con todo lo que la vista muestra ya calculado:
     * textos, colores de las etiquetas, qué botones van y sus rutas.
     *
     * @return object{programacion_id: int, recorrido_id: int, posicion: int, total_dias: int, separar: bool, es_hoy: bool,
     *     fecha: string, fecha_orden: string, dia_semana: string,
     *     turno_id: ?int, turno: string, horario: string, vehiculo_id: ?int, placa: string, vehiculo: string,
     *     conductor_id: ?int, conductor: string, ayudantes: array<int, array{id: int, nombre: string}>, zona: string,
     *     estado_clave: string, estado_dia: string, color_estado_dia: string, reprogramado: bool, horas_reales: ?string,
     *     dia_editable: bool, dia_con_finalizar: bool, dia_finalizable: bool, motivo_bloqueo: string,
     *     url_ver: string, url_historial: string, url_modificar_dia: string, url_finalizar_dia: string, url_eliminar_dia: string}
     */
    private function filaDeLaTabla(Recorrido $linea, ?Recorrido $anterior, bool $reprogramado): object
    {
        $programacion = $linea->programacion;
        $fecha = $linea->fecha_ejecucion;
        $yaPaso = $fecha->isBefore(today());

        // El único estado que se muestra es el del recorrido (el día): pendiente → en curso → completado / cancelado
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

            'estado_clave' => $linea->estado,
            'estado_dia' => $estadoDia,
            'color_estado_dia' => $colorEstadoDia,
            // No es un estado: marca que este día tuvo un cambio de turno, vehículo o personal
            'reprogramado' => $reprogramado,
            'horas_reales' => $linea->hora_inicio_real
                ? $linea->hora_inicio_real->format('H:i').' – '.($linea->hora_fin_real?->format('H:i') ?? '…')
                : null,

            // Acciones de ESTE DÍA (nada se puede en una programación finalizada):
            // ✏️ modificar y 🗑 eliminar: un día pendiente que no pasó
            'dia_editable' => ! $finalizada && $linea->estado === 'pendiente' && ! $yaPaso,
            // 🏁 finalizar: se muestra en todo día pendiente o en curso, pero solo se puede usar si ya llegó (hoy o antes)
            'dia_con_finalizar' => ! $finalizada && in_array($linea->estado, ['pendiente', 'en_curso'], true),
            'dia_finalizable' => ! $finalizada && in_array($linea->estado, ['pendiente', 'en_curso'], true) && ! $fecha->isFuture(),
            'motivo_bloqueo' => match (true) {
                $finalizada => 'Programación finalizada: ya no admite cambios',
                $linea->estado === 'completado' => 'Este día ya terminó',
                default => 'Este día ya no admite cambios',
            },

            // El 👁 y el historial de la fila son de este día
            'url_ver' => route('panel.programaciones.show', [$programacion, 'fecha' => $fecha->toDateString()]),
            // El historial de la fila es el de este día (más lo general de la programación, como su creación)
            'url_historial' => route('panel.programaciones.historial', [$programacion, 'fecha' => $fecha->toDateString()]),
            'url_modificar_dia' => route('panel.programaciones.modificar-cesta', $programacion),
            'url_finalizar_dia' => route('panel.programaciones.finalizar-dia', [$programacion, $linea]),
            'url_eliminar_dia' => route('panel.programaciones.eliminar-dia', [$programacion, $linea]),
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
            fputcsv($salida, ['Turno', 'Horario', 'Vehículo', 'Conductor', 'Ayudantes', 'Zona', 'Días', 'Desde', 'Hasta', 'Estado'], ';', '"', '');

            foreach ($programaciones as $programacion) {
                fputcsv($salida, $this->filaParaExportar($programacion), ';', '"', '');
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
     * El estado es el del día (recorrido). La tabla lo filtra ella misma, fila por fila ($filtrarEstado = false);
     * Excel e impresión, que listan programaciones, traen las que tienen algún día en ese estado.
     *
     * @return array{0: Builder, 1: array{q: string, desde: ?string, hasta: ?string, zona_id: ?string, turno_id: ?string, estado: ?string}, 2: MessageBag}
     */
    private function programacionesFiltradas(Request $request, bool $filtrarEstado = true): array
    {
        $errores = Validator::make($request->query(), [
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'zona_id' => ['nullable', 'integer'],
            'turno_id' => ['nullable', 'integer'],
            'estado' => ['nullable', Rule::in(self::ESTADOS_DEL_DIA)],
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
            ->when($filtrarEstado && $filtros['estado'] === 'reprogramado', fn ($query) => $query->whereHas('historial', fn ($registros) => $registros
                ->whereNotNull('fecha')
                ->where(fn ($cambios) => $cambios->whereJsonContainsKey('cambios->Turno')
                    ->orWhereJsonContainsKey('cambios->Vehículo')
                    ->orWhereJsonContainsKey('cambios->Conductor')
                    ->orWhereJsonContainsKey('cambios->Ayudantes'))))
            ->when($filtrarEstado && $filtros['estado'] && $filtros['estado'] !== 'reprogramado', fn ($query) => $query
                ->whereHas('recorridos', fn ($dias) => $dias->where('estado', $filtros['estado'])));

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

    /**
     * Detalle de la programación. Con ?fecha=Y-m-d (el 👁 de cada fila) es el detalle de ESE día: su turno,
     * vehículo, personal y estado, y solo su historial (más lo general, como la creación).
     */
    public function show(Request $request, Programacion $programacion): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $request->validate(['fecha' => ['nullable', 'date']]);
            $fecha = $request->date('fecha')?->toDateString();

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
                'recorridos.vehiculo.modelo',
                'recorridos.conductor',
                'recorridos.ayudantes',
            ]);

            $diasReprogramados = $this->diasReprogramados([$programacion->id]);

            /** @var Recorrido|null $dia el día pedido (null = toda la programación) */
            $dia = $fecha ? $programacion->recorridos->first(fn (Recorrido $r) => $r->fecha_ejecucion->toDateString() === $fecha) : null;

            if ($fecha && ! $dia) {
                return response()->json(['message' => 'Ese día ya no existe en la programación.'], 404);
            }

            $historial = $programacion->historial->filter(
                fn ($registro) => ! $dia || $registro->fecha === null || $registro->fecha->toDateString() === $fecha
            );

            $historialFormateado = $historial->map(function ($registro) {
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

            // Personal, turno y vehículo: los del día pedido o, sin día, los de la programación
            $conductor = $dia ? $dia->conductor : $programacion->conductor;
            $ayudantes = $dia ? $dia->ayudantes : $programacion->ayudantes;
            $turno = $dia ? $dia->turno : $programacion->turno;
            $vehiculo = $dia ? $dia->vehiculo : $programacion->vehiculo;

            $conductorData = [
                'id' => $conductor?->id,
                'nombre' => $conductor?->nombre_completo ?? '—',
                'nombre_completo' => $conductor?->nombre_completo ?? '—',
                'dni' => $conductor?->dni ?? '—',
                'numero_documento' => $conductor?->dni ?? '—',
                'funcion' => $conductor?->funcion?->nombre ?? 'Conductor',
            ];

            $ayudantesData = $ayudantes->map(fn ($ayu) => [
                'id' => $ayu->id,
                'nombre' => $ayu->nombre_completo,
                'nombre_completo' => $ayu->nombre_completo,
                'dni' => $ayu->dni ?? '—',
                'numero_documento' => $ayu->dni ?? '—',
                'funcion' => $ayu->funcion?->nombre ?? 'Ayudante',
            ])->values();

            // Estado: con día pedido, el del recorrido de ese día (y si tuvo cambios, "reprogramado" aparte)
            return response()->json([
                'id' => $programacion->id,
                'estado' => $dia ? $dia->estado : $programacion->estado,
                'reprogramado' => $dia && isset($diasReprogramados[$programacion->id.'|'.$fecha]),
                'dia_pedido' => $dia ? $dia->fecha_ejecucion->format('d/m/Y').' ('.ucfirst($dia->fecha_ejecucion->locale('es')->dayName).')' : null,
                // Qué número de día es dentro de la programación y a qué hora empezó y terminó de verdad
                'posicion' => $dia ? $programacion->recorridos->search(fn (Recorrido $r) => $r->id === $dia->id) + 1 : null,
                'total_dias' => $programacion->recorridos->count(),
                'horas_reales' => $dia?->hora_inicio_real
                    ? $dia->hora_inicio_real->format('H:i').' – '.($dia->hora_fin_real?->format('H:i') ?? '…')
                    : null,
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
                'turno' => $turno ? ($turno->nombre.' ('.substr($turno->hora_inicio, 0, 5).' - '.substr($turno->hora_fin, 0, 5).')') : '—',
                'vehiculo' => ($vehiculo?->placa ?? '—').($vehiculo?->modelo ? ' - '.$vehiculo->modelo->nombre : ''),
                'vehiculo_placa' => $vehiculo?->placa ?? '—',
                'conductor' => $conductorData,
                'ayudantes' => $ayudantesData,
                'dias_semana' => is_array($programacion->dias_semana) ? implode(', ', $programacion->dias_semana) : $programacion->dias_semana,
                'periodo' => $programacion->fecha_inicio->format('d/m/Y').' al '.$programacion->fecha_termino->format('d/m/Y'),
                'fecha_inicio' => $programacion->fecha_inicio->format('Y-m-d'),
                'fecha_termino' => $programacion->fecha_termino->format('Y-m-d'),
                'grupo_nombre' => $programacion->grupo?->nombre ?? 'Sin grupo',
                'historial' => $historialFormateado,
                'detalle_dias' => $programacion->recorridos->filter(fn (Recorrido $r) => ! $fecha || $r->id === $dia?->id)->map(fn ($dia) => [
                    'fecha' => $dia->fecha_ejecucion->format('d/m/Y'),
                    'dia' => ucfirst($dia->fecha_ejecucion->locale('es')->dayName),
                    'turno' => $dia->turno?->nombre ?? '—',
                    'vehiculo' => $dia->vehiculo?->placa ?? '—',
                    'estado' => $dia->estado,
                    'reprogramado' => isset($diasReprogramados[$programacion->id.'|'.$dia->fecha_ejecucion->toDateString()]),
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

    /**
     * Elimina un solo día de la programación (lo borra); los demás días no cambian.
     *
     * Los días guardados mandan: una fecha que no tiene su día ya no es ruta por iniciar, ni sale en la app,
     * ni marca faltas (ver ValidaInicioDeRecorrido::tieneEseDia). Si era el último día, se elimina también la
     * programación: sin días no queda nada que recorrer.
     */
    public function eliminarDia(Programacion $programacion, Recorrido $recorrido): RedirectResponse
    {
        $recorrido->setRelation('programacion', $programacion);

        if ($error = $this->errorAlEliminarDia($recorrido)) {
            return back()->with('error', $error);
        }

        $fecha = $recorrido->fecha_ejecucion->format('d/m/Y');
        $programacionesBorradas = DB::transaction(fn () => $this->borrarDias(collect([$recorrido])));

        // Vuelve a la misma pantalla, con los filtros que tenía
        return back()->with('exito', $programacionesBorradas > 0
            ? "Se eliminó el día {$fecha}. Era el único día de la programación #{$programacion->id}, así que también se eliminó la programación."
            : "Se eliminó el día {$fecha} de la programación #{$programacion->id}. Los demás días no cambian.");
    }

    /**
     * Elimina de una vez los días marcados en la tabla (pueden ser de varias programaciones). Se aplican las
     * mismas reglas que al eliminar un día; si alguno no se puede eliminar, no se elimina ninguno.
     */
    public function eliminarDias(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'recorrido_ids' => ['required', 'array', 'min:1'],
            'recorrido_ids.*' => ['required', 'integer', 'distinct'],
        ], [
            'recorrido_ids.required' => 'Marca al menos un día para eliminar.',
            'recorrido_ids.min' => 'Marca al menos un día para eliminar.',
        ]);

        $dias = Recorrido::with('programacion')->whereIn('id', $datos['recorrido_ids'])->orderBy('fecha_ejecucion')->get();

        if ($dias->count() !== count($datos['recorrido_ids'])) {
            return back()->with('error', 'Algunos de los días marcados ya no existen. Recarga la página y vuelve a intentarlo.');
        }

        $errores = $dias->map(fn (Recorrido $dia) => $this->errorAlEliminarDia($dia))->filter()->values();

        if ($errores->isNotEmpty()) {
            return back()->with('error', 'No se eliminó ningún día. '.$errores->take(3)->implode(' ')
                .($errores->count() > 3 ? ' Y '.($errores->count() - 3).' más.' : ''));
        }

        $programacionesBorradas = DB::transaction(fn () => $this->borrarDias($dias));

        $mensaje = $dias->count() === 1 ? 'Se eliminó 1 día.' : "Se eliminaron {$dias->count()} días.";

        if ($programacionesBorradas > 0) {
            $mensaje .= $programacionesBorradas === 1
                ? ' Una programación se quedó sin días, así que también se eliminó.'
                : " {$programacionesBorradas} programaciones se quedaron sin días, así que también se eliminaron.";
        }

        return back()->with('exito', $mensaje.' Los demás días no cambian.');
    }

    /**
     * Por qué no se puede eliminar un día, o null si se puede: no en una programación finalizada,
     * ni un día que ya se inició, terminó o pasó.
     */
    private function errorAlEliminarDia(Recorrido $dia): ?string
    {
        $fecha = $dia->fecha_ejecucion->format('d/m/Y');

        return match (true) {
            $dia->programacion->estado === Programacion::ESTADO_FINALIZADA => "El día {$fecha} es de la programación #{$dia->programacion_id}, que está finalizada.",
            $dia->estado !== 'pendiente' => "El día {$fecha} ya se inició o terminó.",
            $dia->fecha_ejecucion->isBefore(today()) => "El día {$fecha} ya pasó.",
            default => null,
        };
    }

    /**
     * Borra esos días (ya validados) y deja constancia en el historial de cada programación. Si una
     * programación se queda sin días, se elimina entera: si no, al abrir Programación se le volverían a
     * generar. Devuelve cuántas programaciones se eliminaron.
     *
     * @param  \Illuminate\Support\Collection<int, Recorrido>  $dias
     */
    private function borrarDias(\Illuminate\Support\Collection $dias): int
    {
        $programacionesBorradas = 0;

        foreach ($dias->groupBy('programacion_id') as $diasDeLaProgramacion) {
            $programacion = $diasDeLaProgramacion->first()->programacion;

            if ($programacion->recorridos()->count() === $diasDeLaProgramacion->count()) {
                $programacion->recorridos()->get()->each->delete();
                $programacion->ayudantes()->detach();
                $programacion->delete();
                $programacionesBorradas++;

                continue;
            }

            foreach ($diasDeLaProgramacion as $dia) {
                $fecha = $dia->fecha_ejecucion->format('d/m/Y');
                $dia->delete();

                $programacion->registrarHistorial(
                    'modificada',
                    "Se eliminó el día {$fecha}; los demás días no cambian.",
                    ['Día' => ['antes' => $fecha, 'despues' => 'Eliminado']],
                    $dia->fecha_ejecucion->toDateString(),
                );
            }

            // Si los días que quedan ya terminaron, la programación termina
            $programacion->finalizarSiTerminoTodo();
        }

        return $programacionesBorradas;
    }

    /**
     * Finaliza un solo día: queda "completado", igual que cuando el conductor termina el recorrido.
     * Los demás días no cambian. Cuando ya no le quedan días por hacer, la programación termina sola.
     */
    public function finalizarDia(Programacion $programacion, Recorrido $recorrido): RedirectResponse
    {
        if ($error = $this->errorSiEstaFinalizada($programacion)) {
            return back()->with('error', $error);
        }

        $fecha = $recorrido->fecha_ejecucion->format('d/m/Y');

        if (! in_array($recorrido->estado, ['pendiente', 'en_curso'], true)) {
            return back()->with('error', "El día {$fecha} ya terminó.");
        }

        if ($recorrido->fecha_ejecucion->isAfter(today())) {
            return back()->with('error', "El día {$fecha} todavía no llega: no se puede finalizar.");
        }

        DB::transaction(function () use ($programacion, $recorrido, $fecha) {
            $antes = $recorrido->estado === 'en_curso' ? 'En curso' : 'Pendiente';

            $recorrido->update([
                'estado' => 'completado',
                // La hora de fin solo es real si se finaliza el mismo día
                'hora_fin_real' => $recorrido->hora_fin_real ?? ($recorrido->fecha_ejecucion->isToday() ? now() : null),
                'observacion' => $recorrido->observacion ?? 'Finalizado desde Programación.',
            ]);

            $programacion->registrarHistorial(
                'modificada',
                "Se finalizó el día {$fecha}; los demás días no cambian.",
                ['Día' => ['antes' => $antes, 'despues' => 'Completado']],
                $recorrido->fecha_ejecucion->toDateString(),
            );

            // Si era el último día por hacer, la programación termina
            $programacion->finalizarSiTerminoTodo();
        });

        return back()->with('exito', "Se finalizó el día {$fecha} de la programación #{$programacion->id}. Los demás días no cambian.");
    }

    /**
     * Historial de cambios de la programación, del más reciente al más antiguo. Con ?fecha=Y-m-d (el botón
     * de cada fila) trae solo los cambios de ese día, más los de toda la programación (como su creación).
     */
    public function historial(Request $request, Programacion $programacion): JsonResponse
    {
        $request->validate(['fecha' => ['nullable', 'date']]);
        $fecha = $request->date('fecha')?->toDateString();

        $registros = $programacion->historial->filter(
            fn (HistorialProgramacion $registro) => $fecha === null || $registro->fecha === null || $registro->fecha->toDateString() === $fecha
        );

        return response()->json($registros->map(fn ($registro) => [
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
        $mensajes = $this->validador($request)->errors();
        $errores = collect($mensajes->all())->unique()->values();

        $respuesta = ['valido' => $errores->isEmpty(), 'errores' => $errores];

        $dias = (array) $request->input('dias_semana', []);
        $inicio = (string) $request->input('fecha_inicio');
        $fin = (string) $request->input('fecha_termino');

        if ($errores->isEmpty()) {
            $respuesta['dias_de_recoleccion'] = count($this->diasEfectivos($inicio, $fin, $dias));
            $respuesta['feriados_excluidos'] = $this->feriadosExcluidos($inicio, $fin, $dias);
        } elseif (! $mensajes->hasAny(['fecha_inicio', 'fecha_termino', 'dias_semana', 'dias_semana.*', 'turno_id'])) {
            $respuesta['sugerencias'] = $this->sugerenciasDeLaSolicitud($request, $dias, $inicio, $fin);
        }

        return response()->json($respuesta);
    }

    /**
     * Sugerencias de reemplazo para el personal con problemas de disponibilidad o ya ocupado en otra programación.
     *
     * @param  array<int, string>  $dias
     * @return array<int, array{reemplazar_id: int, por_id: ?int, rol: string, texto: string}>
     */
    private function sugerenciasDeLaSolicitud(Request $request, array $dias, string $inicio, string $fin): array
    {
        $fechas = $this->diasEfectivos($inicio, $fin, $dias);
        $conductorId = $request->filled('conductor_id') ? (int) $request->input('conductor_id') : null;
        $ayudanteIds = array_values(array_filter(array_map('intval', (array) $request->input('ayudantes', []))));

        if ($fechas === [] || ! $request->filled('turno_id')) {
            return [];
        }

        $problemas = $this->problemasDePersonal($conductorId, $ayudanteIds, $fechas);

        // También se sugiere reemplazo para quien ya está en otra programación del mismo turno y días
        $enOtraProgramacion = $this->personalOcupadoEnDias($request->input('turno_id'), $fechas);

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
                $reemplazos = $this->sugerirReemplazos(
                    $problemasPersonal,
                    array_filter([$conductorId, ...$ayudanteIds]),
                    $fechasEfectivas,
                    (int) $grupo->turno_id,
                );

                foreach ($reemplazos as $s) {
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
            foreach ($this->choquesConLoProgramado($grupo->turno_id, $fechasEfectivas, $grupo->vehiculo_id, $conductorId, $ayudanteIds, $grupo->zona_id) as [, $mensaje]) {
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
     * Valida los datos, ayudantes dinámicos, contratos, vacaciones y unicidad compuesta.
     *
     * @return array<string, mixed>
     */
    private function validar(Request $request): array
    {
        return $this->validador($request)->validate();
    }

    /**
     * Construye el validador sin ejecutarlo: lo usan el guardado (que lanza los errores) y
     * "Validar Disponibilidad" (que solo los informa).
     */
    private function validador(Request $request): ValidatorContract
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
            // No se programa en fechas que ya pasaron
            'fecha_inicio' => ['required', 'date', 'after_or_equal:today'],
            'fecha_termino' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'grupo_personal_id' => ['nullable', 'exists:grupos_personal,id'],
        ];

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

        $validador->after(function ($validador) use ($request) {
            $errores = $validador->errors();

            // 1. Grupo y zona activos. Con grupo, la zona, el turno y el vehículo son los del grupo
            $grupo = $request->filled('grupo_personal_id') ? GrupoPersonal::find($request->input('grupo_personal_id')) : null;
            $zona = Zona::find($request->input('zona_id'));

            if ($grupo && ! $grupo->activo) {
                $errores->add('grupo_personal_id', 'El grupo seleccionado está inactivo.');
            }

            if ($zona && ! $zona->estado) {
                $errores->add('zona_id', 'La zona seleccionada está inactiva.');
            }

            if ($grupo && $zona && $zona->id !== $grupo->zona_id) {
                $errores->add('zona_id', "La zona debe ser la del grupo «{$grupo->nombre}». Para usar otra zona, programa sin grupo.");
            }

            if ($grupo && $request->filled('turno_id') && (int) $request->input('turno_id') !== $grupo->turno_id) {
                $errores->add('turno_id', "El turno debe ser el del grupo «{$grupo->nombre}». Para usar otro turno, programa sin grupo.");
            }

            if ($grupo && $request->filled('vehiculo_id') && (int) $request->input('vehiculo_id') !== $grupo->vehiculo_id) {
                $errores->add('vehiculo_id', "El vehículo debe ser el del grupo «{$grupo->nombre}». Para usar otro vehículo, programa sin grupo.");
            }

            $turnoId = $request->input('turno_id');
            $fechaInicio = $request->input('fecha_inicio');
            $fechaTermino = $request->input('fecha_termino');
            $vehiculoId = $request->input('vehiculo_id');
            $conductorId = $request->input('conductor_id');
            $ayudantes = (array) $request->input('ayudantes', []);
            $ayudantesElegidos = array_filter($ayudantes);

            if (! $turnoId || ! $fechaInicio || ! $fechaTermino) {
                return;
            }

            // 2. Debe quedar al menos un día de recolección: coincidir con los días elegidos y no ser feriado
            $fechasDeRecoleccion = [];

            if (! $errores->hasAny(['fecha_inicio', 'fecha_termino', 'dias_semana', 'dias_semana.*'])) {
                $fechasDeRecoleccion = $this->diasEfectivos($fechaInicio, $fechaTermino, (array) $request->input('dias_semana', []));

                if ($fechasDeRecoleccion === []) {
                    $errores->add('dias_semana', 'En ese rango no queda ningún día de recolección: los días elegidos no coinciden con las fechas o todas son feriados.');
                }
            }

            // 3. El conductor no puede repetirse como ayudante, y cada uno debe tener su función
            if ($conductorId && in_array((int) $conductorId, array_map('intval', $ayudantes), true)) {
                $errores->add('conductor_id', 'El conductor no puede ser asignado también como ayudante.');
                $errores->add('ayudantes', 'El conductor no puede repetirse en la lista de ayudantes.');
            }

            if ($conductorId && ! $this->tieneFuncion($conductorId, 'Conductor')) {
                $errores->add('conductor_id', 'La persona seleccionada como conductor no tiene la función de Conductor.');
            }

            foreach ($ayudantesElegidos as $ayudanteId) {
                if (! $this->tieneFuncion($ayudanteId, 'Ayudante')) {
                    $errores->add('ayudantes', 'Uno o más ayudantes no tienen la función de Ayudante.');
                    break;
                }
            }

            // 4. El vehículo debe estar activo y alcanzar para todo el personal
            $vehiculo = $vehiculoId ? Vehiculo::find($vehiculoId) : null;

            if ($vehiculo && ! $vehiculo->estado) {
                $errores->add('vehiculo_id', 'El vehículo seleccionado está inactivo.');
            }

            $personasAsignadas = ($conductorId ? 1 : 0) + count($ayudantesElegidos);

            if ($vehiculo && $personasAsignadas > $vehiculo->capacidad_ocupantes) {
                $errores->add('ayudantes', "El vehículo solo admite {$vehiculo->capacidad_ocupantes} personas (conductor incluido) y se asignaron {$personasAsignadas}.");
            }

            // 5. Personal con contrato vigente y sin vacaciones aprobadas en los días de recolección
            foreach ($this->problemasDePersonal($conductorId ? (int) $conductorId : null, array_map('intval', $ayudantesElegidos), $fechasDeRecoleccion) as $problema) {
                $errores->add($problema['campo'], $problema['mensaje']);
            }

            // 6. Unicidad compuesta: la zona, el vehículo y las personas no pueden estar en otra programación el mismo turno y día
            foreach ($this->choquesConLoProgramado($turnoId, $fechasDeRecoleccion, $vehiculoId, $conductorId, $ayudantes, $zona?->id) as [$campo, $mensaje]) {
                $errores->add($campo, $mensaje);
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
     * @return array<int, array{0: string, 1: string}> pares [campo, mensaje]
     */
    private function choquesConLoProgramado(mixed $turnoId, array $fechas, mixed $vehiculoId, mixed $conductorId, array $ayudantes, mixed $zonaId = null): array
    {
        if ($fechas === [] || ! $turnoId) {
            return [];
        }

        $choques = [];

        $diasDelTurno = $this->diasDelTurno($turnoId, min($fechas), max($fechas));

        $vehiculoOcupado = $vehiculoId && $diasDelTurno->contains(fn (Recorrido $dia) => (int) $dia->vehiculo_id === (int) $vehiculoId);

        if ($vehiculoOcupado) {
            $choques[] = ['vehiculo_id', 'El vehículo ya está asignado a otra programación en el mismo turno con fechas superpuestas.'];
        }

        $zonaOcupada = $zonaId && $diasDelTurno->contains(fn (Recorrido $dia) => (int) $dia->programacion->zona_id === (int) $zonaId);

        if ($zonaOcupada) {
            $choques[] = ['zona_id', 'La zona ya está asignada a otra programación en el mismo turno con fechas superpuestas.'];
        }

        $ocupados = $this->personalOcupadoEnDias($turnoId, $fechas);
        $ocupadosOtroTurno = $this->personalOcupadoEnOtroTurnoEseDia($turnoId, $fechas);

        if ($conductorId && in_array((int) $conductorId, $ocupados, true)) {
            $choques[] = ['conductor_id', $this->nombreDe($conductorId).': ya tiene una asignación en este turno con fechas superpuestas.'];
        } elseif ($conductorId && in_array((int) $conductorId, $ocupadosOtroTurno, true)) {
            $choques[] = ['conductor_id', $this->nombreDe($conductorId).': ya tiene otro turno asignado alguno de esos días.'];
        }

        foreach (array_filter($ayudantes) as $ayudanteId) {
            if (in_array((int) $ayudanteId, $ocupados, true)) {
                $choques[] = ['ayudantes', $this->nombreDe($ayudanteId).': ya está asignado a otra programación en el mismo turno con fechas superpuestas.'];
            } elseif (in_array((int) $ayudanteId, $ocupadosOtroTurno, true)) {
                $choques[] = ['ayudantes', $this->nombreDe($ayudanteId).': ya tiene otro turno asignado alguno de esos días.'];
            }
        }

        return $choques;
    }

    /**
     * Personal (conductor o ayudante) que ya trabaja algún día de esos en OTRO turno: una persona
     * no puede tener dos turnos distintos el mismo día.
     *
     * @param  array<int, string>  $fechas
     * @return list<int>
     */
    private function personalOcupadoEnOtroTurnoEseDia(mixed $turnoId, array $fechas): array
    {
        if ($fechas === []) {
            return [];
        }

        return Recorrido::with('ayudantes')
            ->where('turno_id', '!=', $turnoId)
            ->where('estado', '!=', 'cancelado')
            ->whereDate('fecha_ejecucion', '>=', min($fechas))
            ->whereDate('fecha_ejecucion', '<=', max($fechas))
            ->whereHas('programacion', fn ($consulta) => $consulta->where('estado', '!=', Programacion::ESTADO_FINALIZADA))
            ->get()
            ->filter(fn (Recorrido $dia) => in_array($dia->fecha_ejecucion->toDateString(), $fechas, true))
            ->flatMap(fn (Recorrido $dia) => [$dia->conductor_id, ...$dia->ayudantes->pluck('id')->all()])
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Personal (conductor o ayudante) que ya trabaja en ese turno alguno de esos días, según el detalle día por día.
     *
     * @param  array<int, string>  $fechas
     * @return list<int>
     */
    private function personalOcupadoEnDias(mixed $turnoId, array $fechas): array
    {
        if ($fechas === [] || ! $turnoId) {
            return [];
        }

        return $this->diasDelTurno($turnoId, min($fechas), max($fechas))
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
     * @return EloquentCollection<int, Recorrido>
     */
    private function diasDelTurno(mixed $turnoId, string $desde, string $hasta): EloquentCollection
    {
        return Recorrido::with(['ayudantes', 'programacion'])
            ->where('turno_id', $turnoId)
            ->where('estado', '!=', 'cancelado')
            ->whereDate('fecha_ejecucion', '>=', $desde)
            ->whereDate('fecha_ejecucion', '<=', $hasta)
            ->whereHas('programacion', fn ($consulta) => $consulta->where('estado', '!=', Programacion::ESTADO_FINALIZADA))
            ->get();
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
    private function sugerirReemplazos(array $problemas, array $asignados, array $fechas, int $turnoId): array
    {
        $ocupados = $this->personalOcupadoEnDias($turnoId, $fechas);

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
}
