<?php

namespace App\Http\Controllers;

use App\Models\Departamento;
use App\Models\Distrito;
use App\Models\Programacion;
use App\Models\Provincia;
use App\Models\Zona;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ZonaController extends Controller
{
    /** Límites geográficos del Perú: [mínimo, máximo]. */
    private const LATITUD_PERU = [-18.5, 0.1];

    private const LONGITUD_PERU = [-81.5, -68.5];

    private const AREA_MINIMA_M2 = 10;

    /**
     * Listado para DataTables: la página carga vacía y la tabla pide los datos en JSON
     * (cada fila trae sus "puntos", que el mapa del modal también usa para pintar las demás zonas).
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            $zonas = Zona::with([
                'distrito.provincia.departamento',
                'coordenadas' => fn ($query) => $query->orderBy('orden_punto'),
            ])
                ->withCount('coordenadas')
                ->orderBy('nombre')
                ->get();

            return response()->json([
                'data' => $zonas->map(fn (Zona $zona): array => $this->filaParaTabla($zona)),
            ]);
        }

        return view('panel.zonas.zonas_servicio.Index', [
            'departamentos' => Departamento::orderBy('nombre')->get(['id', 'nombre']),
            'provincias' => Provincia::orderBy('nombre')->get(['id', 'nombre', 'departamento_id']),
            'distritosUbicacion' => Distrito::orderBy('nombre')->get(['id', 'nombre', 'provincia_id']),
            'distritoPredeterminado' => $this->distritoPredeterminado(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function filaParaTabla(Zona $zona): array
    {
        $distrito = $zona->distrito;

        return [
            'id' => $zona->id,
            'nombre' => $zona->nombre,
            'descripcion' => $zona->descripcion,
            'residuos_promedio_kg' => $zona->residuos_promedio_kg,
            'residuos_texto' => $zona->residuos_promedio_kg !== null ? number_format($zona->residuos_promedio_kg, 2) : '—',
            'distrito_id' => $zona->distrito_id,
            'provincia_id' => $distrito?->provincia_id,
            'departamento_id' => $distrito?->provincia?->departamento_id,
            'distrito' => $distrito?->nombre ?? '—',
            'provincia' => $distrito?->provincia?->nombre ?? '—',
            'departamento' => $distrito?->provincia?->departamento?->nombre ?? '—',
            'area' => (float) $zona->area,
            'coordenadas_count' => $zona->coordenadas_count,
            'estado' => (bool) $zona->estado,
            'creado' => [
                'mostrar' => $zona->creado_en?->format('d/m/Y') ?? '—',
                'ordenar' => $zona->creado_en?->getTimestamp() ?? 0,
            ],
            'puntos' => $zona->coordenadas->map(fn ($c) => [(float) $c->latitud, (float) $c->longitud])->all(),
            'coordenadas' => $zona->coordenadas->map(fn ($c) => ['latitud' => (float) $c->latitud, 'longitud' => (float) $c->longitud])->all(),
            'actualizar_url' => route('panel.zonas.zonas-servicio.update', $zona),
            'eliminar_url' => route('panel.zonas.zonas-servicio.destroy', $zona),
            'estado_url' => route('panel.zonas.zonas-servicio.estado', $zona),
        ];
    }

    /**
     * Avisa, apenas se termina de dibujar un perímetro, si se superpone con otras zonas.
     */
    public function verificarPerimetro(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'zona_id' => ['nullable', 'integer'],
            'coordenadas' => ['required', 'array', 'min:3'],
            'coordenadas.*.lat' => ['required', 'numeric', 'between:'.self::LATITUD_PERU[0].','.self::LATITUD_PERU[1]],
            'coordenadas.*.lng' => ['required', 'numeric', 'between:'.self::LONGITUD_PERU[0].','.self::LONGITUD_PERU[1]],
        ]);

        $choques = $this->zonasQueSuperponen($datos['coordenadas'], $datos['zona_id'] ?? null);

        return response()->json([
            'valido' => $choques->isEmpty(),
            'mensaje' => $choques->isEmpty() ? null : $this->mensajeDeSuperposicion($choques->pluck('nombre')->all()),
            'zonas' => $choques->pluck('id')->values(),
        ]);
    }

    /**
     * Mapa con el perímetro de todas las zonas registradas (Explorador de Zonas Geográficas).
     * Permite filtrar por departamento, provincia y distrito y responder en JSON para peticiones asíncronas.
     */
    public function mapa(Request $request): View|JsonResponse
    {
        $departamentoId = $request->integer('departamento_id');
        $provinciaId = $request->integer('provincia_id');
        $distritoId = $request->integer('distrito_id');

        // Al abrir el mapa se muestra José Leonardo Ortiz; "Limpiar Filtros" deja ver todas las zonas
        $sinFiltros = ! $request->wantsJson() && ! $request->hasAny(['departamento_id', 'provincia_id', 'distrito_id']);
        /** @var Distrito|null $jlo */
        $jlo = $sinFiltros ? Distrito::with('provincia')->find($this->distritoPredeterminado()) : null;

        if ($jlo && $jlo->provincia) {
            $departamentoId = (int) $jlo->provincia->departamento_id;
            $provinciaId = (int) $jlo->provincia_id;
            $distritoId = (int) $jlo->id;
        }

        /** @var Builder<Zona> $zonasQuery */
        $zonasQuery = Zona::with(['distrito.provincia.departamento', 'coordenadas' => fn ($query) => $query->orderBy('orden_punto')])
            ->when($departamentoId, fn ($query, int $id) => $query->whereHas('distrito.provincia', fn ($q) => $q->where('departamento_id', $id)))
            ->when($provinciaId, fn ($query, int $id) => $query->whereHas('distrito', fn ($q) => $q->where('provincia_id', $id)))
            ->when($distritoId, fn ($query, int $id) => $query->where('distrito_id', $id));

        /** @var array<int, array<string, mixed>> $perimetros */
        $perimetros = $zonasQuery->get()->map(function (Zona $zona): array {
            return [
                'id' => $zona->id,
                'nombre' => $zona->nombre,
                'distrito' => $zona->distrito?->nombre,
                'provincia' => $zona->distrito?->provincia?->nombre,
                'departamento' => $zona->distrito?->provincia?->departamento?->nombre,
                'distrito_id' => $zona->distrito_id,
                'provincia_id' => $zona->distrito?->provincia_id,
                'departamento_id' => $zona->distrito?->provincia?->departamento_id,
                'area' => (float) $zona->area,
                'residuos_promedio_kg' => (float) $zona->residuos_promedio_kg,
                'estado' => (bool) $zona->estado,
                'puntos' => $zona->coordenadas
                    ->map(fn ($punto) => [(float) $punto->latitud, (float) $punto->longitud])
                    ->all(),
            ];
        })->all();

        if ($request->wantsJson()) {
            return response()->json([
                'perimetros' => $perimetros,
                'total' => count($perimetros),
                'activas' => collect($perimetros)->where('estado', true)->count(),
                'inactivas' => collect($perimetros)->where('estado', false)->count(),
                'area_total' => round(collect($perimetros)->sum('area'), 2),
            ]);
        }

        return view('panel.zonas.Mapa', [
            'perimetros' => $perimetros,
            'totalZonas' => Zona::count(),
            'departamentos' => Departamento::orderBy('nombre')->get(['id', 'nombre']),
            'provincias' => Provincia::orderBy('nombre')->get(['id', 'nombre', 'departamento_id']),
            'distritos' => Distrito::orderBy('nombre')->get(['id', 'nombre', 'provincia_id']),
            'ubicacionPorDefecto' => $jlo ? [
                'departamento_id' => $departamentoId,
                'provincia_id' => $provinciaId,
                'distrito_id' => $distritoId,
            ] : null,
        ]);
    }

    /**
     * Display the specified resource with its perimeter coordinates.
     */
    public function show(Request $request, Zona $zona): JsonResponse|RedirectResponse
    {
        $zona->load(['distrito.provincia.departamento', 'coordenadas' => fn ($query) => $query->orderBy('orden_punto')]);

        if ($request->wantsJson()) {
            return response()->json([
                'id' => $zona->id,
                'nombre' => $zona->nombre,
                'distrito_id' => $zona->distrito_id,
                'distrito' => $zona->distrito?->nombre,
                'provincia' => $zona->distrito?->provincia?->nombre,
                'departamento' => $zona->distrito?->provincia?->departamento?->nombre,
                'descripcion' => $zona->descripcion,
                'residuos_promedio_kg' => $zona->residuos_promedio_kg,
                'area' => (float) $zona->area,
                'estado' => (bool) $zona->estado,
                'creado_en' => $zona->creado_en?->format('d/m/Y H:i'),
                'coordenadas' => $zona->coordenadas->map(fn ($c) => [
                    'id' => $c->id,
                    'orden_punto' => $c->orden_punto,
                    'lat' => (float) $c->latitud,
                    'lng' => (float) $c->longitud,
                ]),
            ]);
        }

        return redirect()->route('panel.zonas.zonas-servicio.index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $request->validate($this->reglas($request));
        $this->validarPerimetro($datos['coordenadas']);
        $this->validarSinSuperposicion($datos['coordenadas']);

        DB::transaction(function () use ($datos) {
            $zona = Zona::create([
                'distrito_id' => $datos['distrito_id'],
                'nombre' => $datos['nombre'],
                'descripcion' => $datos['descripcion'] ?? null,
                'residuos_promedio_kg' => $datos['residuos_promedio_kg'] ?? null,
                'estado' => $datos['estado'] ?? true,
                'area' => $this->calcularAreaKm2($datos['coordenadas']),
            ]);

            $zona->coordenadas()->createMany($this->puntosDesde($datos['coordenadas']));
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Zona registrada correctamente.'], 201);
        }

        return redirect()
            ->route('panel.zonas.zonas-servicio.index')
            ->with('exito', 'Zona registrada correctamente.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Zona $zona): RedirectResponse|JsonResponse
    {
        $datos = $request->validate($this->reglas($request, $zona));
        $this->validarPerimetro($datos['coordenadas']);
        $this->validarSinSuperposicion($datos['coordenadas'], $zona->id);

        DB::transaction(function () use ($zona, $datos) {
            $zona->update([
                'distrito_id' => $datos['distrito_id'],
                'nombre' => $datos['nombre'],
                'descripcion' => $datos['descripcion'] ?? null,
                'residuos_promedio_kg' => $datos['residuos_promedio_kg'] ?? null,
                'estado' => $datos['estado'] ?? $zona->estado,
                'area' => $this->calcularAreaKm2($datos['coordenadas']),
            ]);

            // Reemplazo completo del perímetro: se borran los puntos anteriores
            // y se crean los nuevos en el orden recibido.
            $zona->coordenadas()->delete();
            $zona->coordenadas()->createMany($this->puntosDesde($datos['coordenadas']));
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Zona actualizada correctamente.']);
        }

        return redirect()
            ->route('panel.zonas.zonas-servicio.index')
            ->with('exito', 'Zona actualizada correctamente.');
    }

    /**
     * Invierte el estado de la zona: Activa pasa a Inactiva y viceversa.
     * No se puede desactivar mientras se trabaje en ella: grupos activos o programaciones
     * vigentes (no finalizadas y que aún no terminan). Activarla siempre se puede.
     */
    public function cambiarEstado(Request $request, Zona $zona): RedirectResponse|JsonResponse
    {
        if ($zona->estado) {
            $grupos = $zona->grupos()->where('activo', true)->pluck('nombre');

            $programacionesVigentes = $zona->programaciones()
                ->where('estado', '!=', Programacion::ESTADO_FINALIZADA)
                ->whereDate('fecha_termino', '>=', now()->toDateString())
                ->count();

            $mensaje = null;

            if ($programacionesVigentes > 0) {
                $mensaje = "No se puede desactivar: la zona tiene {$programacionesVigentes} programación(es) vigente(s). Finalízalas primero.";
            } elseif ($grupos->isNotEmpty()) {
                $mensaje = 'No se puede desactivar: la usan los grupos activos '.$grupos->implode(', ').'. Cambia su zona o desactívalos primero.';
            }

            if ($mensaje) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => $mensaje], 422);
                }

                return back()->with('error', $mensaje);
            }
        }

        $zona->update(['estado' => ! $zona->estado]);

        if ($request->expectsJson()) {
            // "activo" es la clave que lee el componente <x-badge-estado> para repintar la etiqueta
            return response()->json(['message' => 'Estado actualizado correctamente.', 'estado' => $zona->estado, 'activo' => $zona->estado]);
        }

        return back()->with('exito', 'Estado actualizado correctamente.');
    }

    /**
     * Elimina la zona, solo si nadie la usa: los grupos y las programaciones trabajan en ella,
     * y los ciudadanos de la app la tienen como su zona. Si ya no se usa, se puede desactivar.
     * Sus coordenadas se borran solas (cascadeOnDelete en la migración).
     */
    public function destroy(Request $request, Zona $zona): RedirectResponse|JsonResponse
    {
        if ($zona->grupos()->exists() || $zona->programaciones()->exists() || $zona->ciudadanos()->exists()) {
            $mensaje = 'No se puede eliminar: la zona está asignada a grupos, programaciones o ciudadanos. Puedes desactivarla.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $mensaje], 422);
            }

            return redirect()
                ->route('panel.zonas.zonas-servicio.index')
                ->with('error', $mensaje);
        }

        $zona->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Zona eliminada correctamente.']);
        }

        return redirect()
            ->route('panel.zonas.zonas-servicio.index')
            ->with('exito', 'Zona eliminada correctamente.');
    }

    /**
     * Reglas de validación para crear y actualizar zonas.
     *
     * @return array<string, array<int, mixed>>
     */
    private function reglas(Request $request, ?Zona $zona = null): array
    {
        return [
            'distrito_id' => ['required', 'exists:distritos,id'],
            'nombre' => [
                'required',
                'string',
                'max:100',
                Rule::unique('zonas', 'nombre')->where('distrito_id', $request->input('distrito_id'))->ignore($zona?->id),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'residuos_promedio_kg' => ['nullable', 'numeric', 'min:0', 'max:100000', 'decimal:0,2'],
            'estado' => ['sometimes', 'boolean'],
            'coordenadas' => ['required', 'array', 'min:3'],
            'coordenadas.*.lat' => ['required', 'numeric', 'between:'.self::LATITUD_PERU[0].','.self::LATITUD_PERU[1]],
            'coordenadas.*.lng' => ['required', 'numeric', 'between:'.self::LONGITUD_PERU[0].','.self::LONGITUD_PERU[1]],
        ];
    }

    /**
     * Da forma a los puntos validados para insertarlos en coordenadas_zona,
     * asignando el orden según su posición en el arreglo recibido.
     *
     * @param  array<int, array{lat: float, lng: float}>  $coordenadas
     * @return array<int, array<string, mixed>>
     */
    private function puntosDesde(array $coordenadas): array
    {
        return collect($coordenadas)->values()->map(fn ($punto, $indice) => [
            'latitud' => $punto['lat'],
            'longitud' => $punto['lng'],
            'orden_punto' => $indice + 1,
        ])->all();
    }

    /**
     * Calcula el área de un polígono geográfico (en km²) a partir de sus
     * vértices lat/lng, proyectándolos a un plano local en metros
     * (aproximación válida para áreas a escala de ciudad) y aplicando
     * la fórmula del área de Gauss (shoelace).
     *
     * @param  array<int, array{lat: float, lng: float}>  $coordenadas
     */
    private function calcularAreaKm2(array $coordenadas): float
    {
        return round($this->calcularAreaM2($coordenadas) / 1_000_000, 2);
    }

    /**
     * Un perímetro cuyos puntos están en línea recta (o repetidos) no encierra ningún terreno.
     *
     * @param  array<int, array{lat: float, lng: float}>  $coordenadas
     */
    private function validarPerimetro(array $coordenadas): void
    {
        if ($this->calcularAreaM2($coordenadas) < self::AREA_MINIMA_M2) {
            throw ValidationException::withMessages([
                'coordenadas' => 'El perímetro no encierra un área válida: los puntos no pueden estar en línea recta ni repetidos.',
            ]);
        }
    }

    /**
     * Las zonas no pueden superponerse: el perímetro nuevo no puede compartir superficie con el de otra zona
     * (compartir un borde sí se permite).
     *
     * @param  array<int, array{lat: float, lng: float}>  $coordenadas
     */
    private function validarSinSuperposicion(array $coordenadas, ?int $zonaId = null): void
    {
        $choques = $this->zonasQueSuperponen($coordenadas, $zonaId);

        if ($choques->isNotEmpty()) {
            throw ValidationException::withMessages([
                'coordenadas' => $this->mensajeDeSuperposicion($choques->pluck('nombre')->all()),
            ]);
        }
    }

    /**
     * Zonas ya registradas (menos la que se está editando) con las que choca el perímetro.
     *
     * @param  array<int, array{lat: float, lng: float}>  $coordenadas
     * @return Collection<int, Zona>
     */
    private function zonasQueSuperponen(array $coordenadas, ?int $zonaId): Collection
    {
        $nuevo = collect($coordenadas)->values()->map(fn ($punto) => [(float) $punto['lat'], (float) $punto['lng']])->all();

        return Zona::with(['coordenadas' => fn ($consulta) => $consulta->orderBy('orden_punto')])
            ->when($zonaId, fn ($consulta) => $consulta->where('id', '!=', $zonaId))
            ->get()
            ->filter(fn (Zona $zona) => Zona::perimetrosSeSuperponen(
                $nuevo,
                $zona->coordenadas->map(fn ($punto) => [(float) $punto->latitud, (float) $punto->longitud])->all(),
            ))
            ->values();
    }

    /**
     * @param  array<int, string>  $nombres
     */
    private function mensajeDeSuperposicion(array $nombres): string
    {
        $lista = collect($nombres)->take(3)->map(fn (string $nombre) => "«{$nombre}»")->implode(', ');
        $resto = count($nombres) - 3;

        return 'El perímetro se superpone con '.(count($nombres) === 1 ? 'la zona ' : 'las zonas ').$lista
            .($resto > 0 ? " y {$resto} más" : '').'. Las zonas no pueden superponerse: ajusta los puntos.';
    }

    /**
     * Distrito que se propone al registrar una zona: el proyecto es para José Leonardo Ortiz (Chiclayo, Lambayeque).
     */
    private function distritoPredeterminado(): ?int
    {
        return Distrito::where('nombre', 'like', '%Leonardo Ortiz%')
            ->whereHas('provincia', fn ($consulta) => $consulta->where('nombre', 'Chiclayo'))
            ->value('id');
    }

    /**
     * @param  array<int, array{lat: float, lng: float}>  $coordenadas
     */
    private function calcularAreaM2(array $coordenadas): float
    {
        $puntos = collect($coordenadas)->values();
        $latitudPromedio = deg2rad($puntos->avg('lat'));

        $metrosPorGradoLat = 111_320;
        $metrosPorGradoLng = 111_320 * cos($latitudPromedio);

        $plano = $puntos->map(fn ($punto) => [
            'x' => $punto['lng'] * $metrosPorGradoLng,
            'y' => $punto['lat'] * $metrosPorGradoLat,
        ])->values();

        $areaM2 = 0.0;
        $total = $plano->count();

        for ($i = 0; $i < $total; $i++) {
            $actual = $plano[$i];
            $siguiente = $plano[($i + 1) % $total];
            $areaM2 += ($actual['x'] * $siguiente['y']) - ($siguiente['x'] * $actual['y']);
        }

        return abs($areaM2) / 2;
    }
}
