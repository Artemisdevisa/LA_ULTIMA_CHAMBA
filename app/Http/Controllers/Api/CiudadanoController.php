<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CoordenadaRecorrido;
use App\Models\CoordenadasZona;
use App\Models\Personal;
use App\Models\Recorrido;
use App\Models\Resena;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * API de la app móvil del ciudadano: zonas (con su perímetro), los días de recolección de su zona,
 * el seguimiento del camión en tiempo real, la calificación del servicio y el historial.
 * El ciudadano solo ve los recorridos de la zona donde vive.
 */
class CiudadanoController extends Controller
{
    public const ESTADO_COMPLETADO = 'completado';

    public const ESTADO_EN_CURSO = 'en_curso';

    private const RELACIONES_RECORRIDO = ['programacion.zona', 'programacion.vehiculo', 'programacion.turno', 'conductor', 'ayudantes'];

    /**
     * Zonas activas con su perímetro, para elegir la zona al registrarse o verla en el mapa.
     */
    public function zonas(): JsonResponse
    {
        $zonas = Zona::with(['distrito', 'coordenadas' => fn ($consulta) => $consulta->orderBy('orden_punto')])
            ->where('estado', true)
            ->orderBy('nombre')
            ->get();

        return response()->json([
            'zonas' => $zonas->map(fn (Zona $zona) => $this->datosDeZona($zona, conPerimetro: true))->values(),
        ]);
    }

    /**
     * La zona activa que contiene la ubicación del ciudadano.
     */
    public function ubicarZona(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'latitud' => ['required', 'numeric', 'between:-90,90'],
            'longitud' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $zona = Zona::with(['distrito', 'coordenadas' => fn ($consulta) => $consulta->orderBy('orden_punto')])
            ->where('estado', true)
            ->get()
            ->first(fn (Zona $zona) => Zona::perimetroContiene(
                $this->perimetro($zona),
                (float) $datos['latitud'],
                (float) $datos['longitud'],
            ));

        if (! $zona) {
            return response()->json(['mensaje' => 'Tu ubicación no está dentro de ninguna zona de recolección.', 'zona' => null], 404);
        }

        return response()->json(['zona' => $this->datosDeZona($zona, conPerimetro: true)]);
    }

    /**
     * Días de recolección de la zona del ciudadano en un mes (por defecto, el actual).
     */
    public function programaciones(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'mes' => ['nullable', 'date_format:Y-m'],
        ]);

        $ciudadano = $request->user();

        if ($respuesta = $this->rechazarSinZona($ciudadano)) {
            return $respuesta;
        }

        $mes = Carbon::createFromFormat('Y-m-d', ($datos['mes'] ?? now()->format('Y-m')).'-01')->startOfDay();

        $dias = $this->recorridosDeLaZona($ciudadano)
            ->with(self::RELACIONES_RECORRIDO)
            ->whereBetween('fecha_ejecucion', [$mes->toDateString(), $mes->copy()->endOfMonth()->toDateString().' 23:59:59'])
            ->where('estado', '!=', 'cancelado')
            ->get()
            ->sortBy(fn (Recorrido $dia) => $dia->fecha_ejecucion->toDateString().' '.$dia->programacion?->turno?->hora_inicio)
            ->values();

        return response()->json([
            'mes' => $mes->format('Y-m'),
            'zona' => $this->datosDeZona($ciudadano->zona),
            'programaciones' => $dias->map(fn (Recorrido $dia) => $this->datosDelDia($dia))->values(),
        ]);
    }

    /**
     * Recorridos ya realizados en la zona del ciudadano, con su calificación promedio.
     */
    public function historial(Request $request): JsonResponse
    {
        $ciudadano = $request->user();

        if ($respuesta = $this->rechazarSinZona($ciudadano)) {
            return $respuesta;
        }

        $recorridos = $this->recorridosDeLaZona($ciudadano)
            ->with(self::RELACIONES_RECORRIDO)
            ->withAvg('resenas', 'calificacion')
            ->withCount('resenas')
            ->where('estado', self::ESTADO_COMPLETADO)
            ->orderByDesc('fecha_ejecucion')
            ->orderByDesc('hora_inicio_real')
            ->limit(100)
            ->get();

        $misCalificaciones = Resena::where('usuario_id', $ciudadano->id)
            ->whereIn('recorrido_id', $recorridos->pluck('id'))
            ->pluck('calificacion', 'recorrido_id');

        return response()->json([
            'recorridos' => $recorridos->map(fn (Recorrido $recorrido) => array_merge($this->datosDelDia($recorrido), [
                'calificacion_promedio' => $recorrido->resenas_avg_calificacion !== null ? round((float) $recorrido->resenas_avg_calificacion, 1) : null,
                'total_calificaciones' => (int) $recorrido->resenas_count,
                'mi_calificacion' => $misCalificaciones->get($recorrido->id),
            ]))->values(),
        ]);
    }

    /**
     * Detalle de un día de recolección: datos del servicio, perímetro de la zona, el trayecto GPS
     * (si ya empezó) y las calificaciones.
     */
    public function detalle(Request $request, Recorrido $recorrido): JsonResponse
    {
        $ciudadano = $request->user();

        if ($respuesta = $this->rechazarSiNoEsDeSuZona($ciudadano, $recorrido)) {
            return $respuesta;
        }

        $recorrido->load(self::RELACIONES_RECORRIDO)->loadAvg('resenas', 'calificacion')->loadCount('resenas');
        $recorrido->programacion?->zona?->load(['coordenadas' => fn ($consulta) => $consulta->orderBy('orden_punto')]);

        $miResena = Resena::where('usuario_id', $ciudadano->id)->where('recorrido_id', $recorrido->id)->first();

        return response()->json([
            'recorrido' => array_merge($this->datosDelDia($recorrido), [
                'zona' => $this->datosDeZona($recorrido->programacion?->zona, conPerimetro: true),
                'observacion' => $recorrido->observacion,
                'coordenadas' => $recorrido->estado === 'pendiente' ? [] : $this->coordenadas($recorrido),
                'calificacion_promedio' => $recorrido->resenas_avg_calificacion !== null ? round((float) $recorrido->resenas_avg_calificacion, 1) : null,
                'total_calificaciones' => (int) $recorrido->resenas_count,
                'mi_resena' => $miResena ? ['calificacion' => $miResena->calificacion, 'comentario' => $miResena->comentario] : null,
                'puede_calificar' => $recorrido->estado === self::ESTADO_COMPLETADO && ! $miResena,
            ]),
        ]);
    }

    /**
     * Posición del camión mientras el recorrido está en curso. La app lo consulta cada pocos
     * segundos; con "despues_de" (id del último punto que ya tiene) solo recibe los puntos nuevos.
     */
    public function seguimiento(Request $request, Recorrido $recorrido): JsonResponse
    {
        $ciudadano = $request->user();

        if ($respuesta = $this->rechazarSiNoEsDeSuZona($ciudadano, $recorrido)) {
            return $respuesta;
        }

        $datos = $request->validate([
            'despues_de' => ['nullable', 'integer', 'min:0'],
        ]);

        $coordenadas = $this->coordenadas($recorrido, (int) ($datos['despues_de'] ?? 0));

        return response()->json([
            'id' => $recorrido->id,
            'estado' => $recorrido->estado,
            'hora_inicio' => $recorrido->hora_inicio_real?->toIso8601String(),
            'hora_fin' => $recorrido->hora_fin_real?->toIso8601String(),
            'coordenadas' => $coordenadas,
            'ultima' => $coordenadas === [] ? null : end($coordenadas),
        ]);
    }

    /**
     * El ciudadano califica (1 a 5 estrellas) un recorrido terminado de su zona, una sola vez.
     */
    public function calificar(Request $request, Recorrido $recorrido): JsonResponse
    {
        $ciudadano = $request->user();

        if ($respuesta = $this->rechazarSiNoEsDeSuZona($ciudadano, $recorrido)) {
            return $respuesta;
        }

        $datos = $request->validate([
            'calificacion' => ['required', 'integer', 'between:1,5'],
            'comentario' => ['nullable', 'string', 'max:500'],
        ], [
            'calificacion.required' => 'Selecciona una calificación de 1 a 5 estrellas.',
            'calificacion.between' => 'La calificación debe ser de 1 a 5 estrellas.',
            'comentario.max' => 'El comentario no puede pasar de 500 caracteres.',
        ]);

        if ($recorrido->estado !== self::ESTADO_COMPLETADO) {
            return response()->json(['mensaje' => 'Solo puedes calificar un recorrido finalizado.'], 409);
        }

        if (Resena::where('usuario_id', $ciudadano->id)->where('recorrido_id', $recorrido->id)->exists()) {
            return response()->json(['mensaje' => 'Ya calificaste este recorrido.'], 409);
        }

        $comentario = isset($datos['comentario']) ? trim($datos['comentario']) : null;

        $resena = Resena::create([
            'usuario_id' => $ciudadano->id,
            'zona_id' => $recorrido->programacion->zona_id,
            'recorrido_id' => $recorrido->id,
            'calificacion' => $datos['calificacion'],
            'comentario' => $comentario === '' ? null : $comentario,
        ]);

        return response()->json([
            'mensaje' => '¡Gracias por tu valoración!',
            'resena' => ['calificacion' => $resena->calificacion, 'comentario' => $resena->comentario],
        ], 201);
    }

    /**
     * @return Builder<Recorrido>
     */
    private function recorridosDeLaZona(User $ciudadano): Builder
    {
        return Recorrido::query()->whereHas('programacion', fn ($consulta) => $consulta->where('zona_id', $ciudadano->zona_id));
    }

    private function rechazarSinZona(User $ciudadano): ?JsonResponse
    {
        if (! $ciudadano->zona_id) {
            return response()->json(['mensaje' => 'Primero selecciona tu zona.'], 409);
        }

        return null;
    }

    private function rechazarSiNoEsDeSuZona(User $ciudadano, Recorrido $recorrido): ?JsonResponse
    {
        if ($respuesta = $this->rechazarSinZona($ciudadano)) {
            return $respuesta;
        }

        if ((int) $recorrido->programacion?->zona_id !== (int) $ciudadano->zona_id) {
            return response()->json(['mensaje' => 'Este recorrido no pertenece a tu zona.'], 403);
        }

        return null;
    }

    /**
     * @return array<int, array{id: int, latitud: float, longitud: float, registrado_en: string|null}>
     */
    private function coordenadas(Recorrido $recorrido, int $despuesDe = 0): array
    {
        return $recorrido->coordenadas()
            ->where('id', '>', $despuesDe)
            ->orderBy('registrado_en')
            ->orderBy('id')
            ->get(['id', 'latitud', 'longitud', 'registrado_en'])
            ->map(fn (CoordenadaRecorrido $punto) => [
                'id' => $punto->id,
                'latitud' => (float) $punto->latitud,
                'longitud' => (float) $punto->longitud,
                'registrado_en' => $punto->registrado_en?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function datosDelDia(Recorrido $dia): array
    {
        $programacion = $dia->programacion;
        $vehiculo = $programacion?->vehiculo;
        $turno = $programacion?->turno;

        return [
            'id' => $dia->id,
            'programacion_id' => $dia->programacion_id,
            'fecha' => $dia->fecha_ejecucion?->toDateString(),
            'estado' => $dia->estado,
            'hora_inicio' => $dia->hora_inicio_real?->toIso8601String(),
            'hora_fin' => $dia->hora_fin_real?->toIso8601String(),
            'zona' => $this->datosDeZona($programacion?->zona),
            'vehiculo' => $vehiculo ? ['id' => $vehiculo->id, 'nombre' => $vehiculo->nombre, 'placa' => $vehiculo->placa] : null,
            'turno' => $turno ? [
                'id' => $turno->id,
                'nombre' => $turno->nombre,
                'hora_inicio' => substr((string) $turno->hora_inicio, 0, 5),
                'hora_fin' => substr((string) $turno->hora_fin, 0, 5),
            ] : null,
            'conductor' => $dia->conductor ? ['id' => $dia->conductor->id, 'nombre' => $dia->conductor->nombre_legible] : null,
            'ayudantes' => $dia->ayudantes->map(fn (Personal $ayudante) => [
                'id' => $ayudante->id,
                'nombre' => $ayudante->nombre_legible,
            ])->values(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function datosDeZona(?Zona $zona, bool $conPerimetro = false): ?array
    {
        if (! $zona) {
            return null;
        }

        $datos = [
            'id' => $zona->id,
            'nombre' => $zona->nombre,
            'descripcion' => $zona->descripcion,
            'distrito' => $zona->distrito?->nombre,
        ];

        if ($conPerimetro) {
            $datos['perimetro'] = array_map(fn (array $punto) => ['latitud' => $punto[0], 'longitud' => $punto[1]], $this->perimetro($zona));
        }

        return $datos;
    }

    /**
     * @return array<int, array{0: float, 1: float}>
     */
    private function perimetro(Zona $zona): array
    {
        return $zona->coordenadas
            ->sortBy('orden_punto')
            ->map(fn (CoordenadasZona $punto) => [(float) $punto->latitud, (float) $punto->longitud])
            ->values()
            ->all();
    }
}
