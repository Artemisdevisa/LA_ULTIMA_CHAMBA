<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ValidaInicioDeRecorrido;
use App\Http\Controllers\Controller;
use App\Models\CoordenadaRecorrido;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Recorrido;
use App\Models\Turno;
use App\Models\Vehiculo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * API de la app móvil del conductor: programaciones, inicio y fin de recorrido, GPS e historial.
 * Todas las rutas exigen token de Sanctum; el conductor solo ve y toca lo que le pertenece.
 */
class ConductorController extends Controller
{
    use ValidaInicioDeRecorrido;

    public const ESTADO_EN_CURSO = 'en_curso';

    public const ESTADO_COMPLETADO = 'completado';

    /** Cuántos días hacia adelante se listan en "Mis Programaciones". */
    private const DIAS_A_MOSTRAR = 30;

    private const RELACIONES_PROGRAMACION = ['zona', 'vehiculo', 'turno', 'conductor', 'ayudantes'];

    /**
     * Días programados del conductor desde hoy hasta DIAS_A_MOSTRAR adelante: una entrada por día,
     * con el personal de ese día (un intercambio hecho desde el Dashboard manda sobre la programación).
     */
    public function programaciones(Request $request): JsonResponse
    {
        $conductorId = $request->user()->id;
        $hoy = now()->startOfDay();
        $hasta = $hoy->copy()->addDays(self::DIAS_A_MOSTRAR);

        $programaciones = Programacion::with(self::RELACIONES_PROGRAMACION)
            ->where('estado', '!=', Programacion::ESTADO_FINALIZADA)
            ->whereDate('fecha_inicio', '<=', $hasta->toDateString())
            ->whereDate('fecha_termino', '>=', $hoy->toDateString())
            ->where(function ($consulta) use ($conductorId, $hoy, $hasta) {
                $consulta->where('conductor_id', $conductorId)
                    ->orWhereHas('recorridos', fn ($dias) => $dias->where('conductor_id', $conductorId)
                        ->whereBetween('fecha_ejecucion', [$hoy->toDateString(), $hasta->toDateString().' 23:59:59']));
            })
            ->get();

        // Registros por día ya creados (pendientes o ejecutados) de esas programaciones, en el rango
        $registros = Recorrido::with(['conductor', 'ayudantes'])
            ->whereIn('programacion_id', $programaciones->pluck('id'))
            ->whereBetween('fecha_ejecucion', [$hoy->toDateString(), $hasta->toDateString().' 23:59:59'])
            ->get()
            ->groupBy(fn (Recorrido $recorrido) => $recorrido->programacion_id.'|'.Carbon::parse($recorrido->fecha_ejecucion)->toDateString());

        $dias = collect();

        foreach ($programaciones as $programacion) {
            $desde = $programacion->fecha_inicio->greaterThan($hoy) ? $programacion->fecha_inicio->copy()->startOfDay() : $hoy->copy();
            $fin = $programacion->fecha_termino->lessThan($hasta) ? $programacion->fecha_termino->copy()->startOfDay() : $hasta->copy();

            for ($dia = $desde; $dia->lessThanOrEqualTo($fin); $dia->addDay()) {
                $fecha = $dia->toDateString();

                if (! $this->correEseDia($programacion, $fecha)) {
                    continue;
                }

                $delDia = $registros->get($programacion->id.'|'.$fecha, collect());

                // Un día ya cerrado (completado o cancelado) ya no es una programación por hacer
                if ($delDia->contains(fn (Recorrido $r) => in_array($r->estado, [self::ESTADO_COMPLETADO, 'cancelado'], true))) {
                    continue;
                }

                $pendiente = $delDia->firstWhere('estado', 'pendiente') ?? $delDia->firstWhere('estado', self::ESTADO_EN_CURSO);
                $conductorDelDia = $pendiente ? (int) $pendiente->conductor_id : (int) $programacion->conductor_id;

                if ($conductorDelDia !== $conductorId) {
                    continue;
                }

                $copia = clone $programacion;
                if ($pendiente) {
                    $copia->setRelation('conductor', $pendiente->conductor);
                    $copia->setRelation('ayudantes', $pendiente->ayudantes);
                }

                $dias->push(['fecha' => $fecha] + $this->datosDeProgramacion($copia));
            }
        }

        return response()->json([
            'programaciones' => $dias
                ->sortBy(fn (array $dia) => $dia['fecha'].' '.($dia['turno']['hora_inicio'] ?? ''))
                ->values(),
        ]);
    }

    /**
     * La programación que el conductor tiene hoy, con el estado de asistencia de su equipo.
     */
    public function programacionDeHoy(Request $request): JsonResponse
    {
        $conductor = $request->user();
        $hoy = now()->toDateString();

        $respuesta = [
            'fecha' => $hoy,
            'hay_programacion' => false,
            'programacion' => null,
            'recorrido' => null,
            'personal' => [],
            'todos_asistieron' => false,
            'puede_iniciar' => false,
            'motivo' => 'No tienes programación para hoy.',
        ];

        // 1. Si ya hay un recorrido de hoy en curso o terminado, se muestra ese
        $recorrido = Recorrido::with(['programacion.zona', 'turno', 'vehiculo', 'conductor', 'ayudantes'])
            ->where('conductor_id', $conductor->id)
            ->whereDate('fecha_ejecucion', $hoy)
            ->whereIn('estado', [self::ESTADO_EN_CURSO, self::ESTADO_COMPLETADO])
            ->orderByRaw("case when estado = 'en_curso' then 0 else 1 end")
            ->first();

        if ($recorrido && $recorrido->estado === self::ESTADO_EN_CURSO) {
            return response()->json($this->respuestaConRecorrido($respuesta, $recorrido, $conductor, $hoy, 'Tienes un recorrido en curso.'));
        }

        // 2. Si no, la primera programación de hoy que todavía puede iniciar
        $programacion = $this->programacionesDeHoy($conductor->id, $hoy)
            ->first(fn (Programacion $candidata) => ! $this->yaIniciada($candidata, $hoy));

        if ($programacion) {
            $personal = $this->personalConAsistencia($programacion->conductor, $programacion->ayudantes, $conductor->id, $hoy);
            $todosAsistieron = $personal->every(fn (array $persona) => $persona['asistio']);
            $error = $this->errorDeProgramacion($programacion, $hoy);

            $motivo = match (true) {
                $error !== [] => reset($error),
                ! $todosAsistieron => 'No todo el personal ha marcado asistencia.',
                default => null,
            };

            return response()->json(array_merge($respuesta, [
                'hay_programacion' => true,
                'programacion' => $this->datosDeProgramacion($programacion),
                'personal' => $personal->values(),
                'todos_asistieron' => $todosAsistieron,
                'puede_iniciar' => $motivo === null,
                'motivo' => $motivo,
            ]));
        }

        // 3. Si ya terminó su recorrido de hoy
        if ($recorrido) {
            return response()->json($this->respuestaConRecorrido($respuesta, $recorrido, $conductor, $hoy, 'Ya completaste tu recorrido de hoy.'));
        }

        return response()->json($respuesta);
    }

    /**
     * Inicia el recorrido de hoy. Solo se permite si todo el personal marcó asistencia.
     */
    public function iniciar(Request $request): JsonResponse
    {
        $conductor = $request->user();
        $hoy = now()->toDateString();

        $datos = $request->validate([
            'programacion_id' => ['required', 'integer', 'exists:programaciones,id'],
        ]);

        $programacion = Programacion::with(self::RELACIONES_PROGRAMACION)->findOrFail($datos['programacion_id']);
        $this->usarPersonalDelDia($programacion, $hoy);

        if ((int) $programacion->conductor_id !== $conductor->id) {
            return response()->json(['mensaje' => 'Esta programación no te corresponde hoy.'], 403);
        }

        if ($error = $this->errorDeProgramacion($programacion, $hoy)) {
            return response()->json(['mensaje' => reset($error), 'errores' => $error], 422);
        }

        if ($this->yaIniciada($programacion, $hoy)) {
            return response()->json(['mensaje' => 'Esta programación ya tiene un recorrido iniciado hoy.'], 422);
        }

        $personal = $this->personalConAsistencia($programacion->conductor, $programacion->ayudantes, $conductor->id, $hoy);
        $faltantes = $personal->reject(fn (array $persona) => $persona['asistio'])->pluck('nombre');

        if ($faltantes->isNotEmpty()) {
            return response()->json([
                'mensaje' => 'No todo el personal ha marcado asistencia: '.$faltantes->implode(', ').'.',
            ], 422);
        }

        $recorrido = DB::transaction(function () use ($programacion, $conductor, $hoy) {
            $recorrido = Recorrido::where('programacion_id', $programacion->id)
                ->whereDate('fecha_ejecucion', $hoy)
                ->lockForUpdate()
                ->first() ?? new Recorrido;

            $recorrido->fill([
                'programacion_id' => $programacion->id,
                'fecha_ejecucion' => $hoy,
                'estado' => self::ESTADO_EN_CURSO,
                'hora_inicio_real' => now(),
                'conductor_id' => $conductor->id,
                'ayudantes_finales' => $programacion->ayudantes->pluck('id')->all(),
            ])->save();

            if ($programacion->estado === Programacion::ESTADO_PENDIENTE) {
                $programacion->update(['estado' => Programacion::ESTADO_INICIADO]);
                $programacion->registrarHistorial('iniciada', 'Primer recorrido iniciado desde la app móvil el '.Carbon::parse($hoy)->format('d/m/Y').'.');
            }

            return $recorrido;
        });

        return response()->json([
            'mensaje' => 'Recorrido iniciado correctamente.',
            'recorrido' => $this->datosDeRecorrido($recorrido->fresh(['programacion.zona', 'turno', 'vehiculo', 'ayudantes'])),
        ], 201);
    }

    /**
     * Guarda uno o varios puntos GPS (la app los envía cada 5 segundos, o en lote si estuvo sin señal).
     */
    public function guardarCoordenadas(Request $request, Recorrido $recorrido): JsonResponse
    {
        if ($respuesta = $this->rechazarSiNoEsSuyo($request, $recorrido)) {
            return $respuesta;
        }

        if ($recorrido->estado !== self::ESTADO_EN_CURSO) {
            return response()->json(['mensaje' => 'El recorrido no está en curso.', 'estado_actual' => $recorrido->estado], 409);
        }

        $datos = $request->validate([
            'coordenadas' => ['required', 'array', 'min:1', 'max:500'],
            'coordenadas.*.latitud' => ['required', 'numeric', 'between:-90,90'],
            'coordenadas.*.longitud' => ['required', 'numeric', 'between:-180,180'],
            'coordenadas.*.registrado_en' => ['nullable', 'date'],
        ]);

        $inicio = $recorrido->hora_inicio_real ?? now()->startOfDay();
        $ahora = now();

        // Último punto ya guardado: si el vehículo no se movió, no se repite la misma coordenada
        $ultimo = $recorrido->coordenadas()->latest('registrado_en')->latest('id')->first();
        $anterior = $ultimo ? $this->clavePunto($ultimo->latitud, $ultimo->longitud) : null;
        $guardadas = 0;

        foreach ($datos['coordenadas'] as $punto) {
            $clave = $this->clavePunto($punto['latitud'], $punto['longitud']);
            if ($clave === $anterior) {
                continue;
            }

            $momento = isset($punto['registrado_en']) ? Carbon::parse($punto['registrado_en'])->setTimezone(config('app.timezone')) : $ahora;

            // Un reloj del celular desfasado no debe dejar puntos fuera del recorrido
            if ($momento->lt($inicio) || $momento->gt($ahora)) {
                $momento = $ahora;
            }

            CoordenadaRecorrido::create([
                'recorrido_id' => $recorrido->id,
                'latitud' => $punto['latitud'],
                'longitud' => $punto['longitud'],
                'registrado_en' => $momento,
            ]);

            $anterior = $clave;
            $guardadas++;
        }

        return response()->json([
            'mensaje' => 'Coordenadas registradas correctamente.',
            'guardadas' => $guardadas,
            'omitidas' => count($datos['coordenadas']) - $guardadas,
        ], 201);
    }

    /**
     * La coordenada con la misma precisión de la base de datos (7 decimales), para comparar puntos.
     */
    private function clavePunto(float|string $latitud, float|string $longitud): string
    {
        return number_format((float) $latitud, 7, '.', '').','.number_format((float) $longitud, 7, '.', '');
    }

    /**
     * Cierra el recorrido con la observación del conductor y deja de aceptar coordenadas.
     */
    public function finalizar(Request $request, Recorrido $recorrido): JsonResponse
    {
        if ($respuesta = $this->rechazarSiNoEsSuyo($request, $recorrido)) {
            return $respuesta;
        }

        $datos = $request->validate([
            'observacion' => ['required', 'string', 'max:500'],
        ], [
            'observacion.required' => 'Ingresa una observación del recorrido.',
            'observacion.max' => 'La observación no puede pasar de 500 caracteres.',
        ]);

        if ($recorrido->estado !== self::ESTADO_EN_CURSO) {
            return response()->json(['mensaje' => 'Solo se puede finalizar un recorrido en curso.', 'estado_actual' => $recorrido->estado], 409);
        }

        $recorrido->update([
            'estado' => self::ESTADO_COMPLETADO,
            'hora_fin_real' => now(),
            'observacion' => trim($datos['observacion']),
        ]);
        $recorrido->programacion->finalizarSiTerminoTodo();

        return response()->json([
            'mensaje' => 'Recorrido finalizado correctamente.',
            'recorrido' => $this->datosDeRecorrido($recorrido->fresh(['programacion.zona', 'turno', 'vehiculo', 'ayudantes'])),
        ]);
    }

    /**
     * Recorridos ya realizados o en curso del conductor, del más reciente al más antiguo.
     */
    public function historial(Request $request): JsonResponse
    {
        $recorridos = Recorrido::with(['programacion.zona', 'turno', 'vehiculo', 'ayudantes'])
            ->where('conductor_id', $request->user()->id)
            ->where('estado', '!=', 'pendiente')
            ->orderByDesc('fecha_ejecucion')
            ->orderByDesc('hora_inicio_real')
            ->limit(100)
            ->get();

        return response()->json([
            'recorridos' => $recorridos->map(fn (Recorrido $recorrido) => $this->datosDeRecorrido($recorrido))->values(),
        ]);
    }

    /**
     * Detalle de un recorrido con su trayectoria GPS completa.
     */
    public function detalle(Request $request, Recorrido $recorrido): JsonResponse
    {
        if ($respuesta = $this->rechazarSiNoEsSuyo($request, $recorrido)) {
            return $respuesta;
        }

        $recorrido->load(['programacion.zona', 'turno', 'vehiculo', 'ayudantes']);

        $coordenadas = $recorrido->coordenadas()
            ->orderBy('registrado_en')
            ->orderBy('id')
            ->get(['latitud', 'longitud', 'registrado_en'])
            ->map(fn (CoordenadaRecorrido $punto) => [
                'latitud' => $punto->latitud,
                'longitud' => $punto->longitud,
                'registrado_en' => $punto->registrado_en?->toIso8601String(),
            ]);

        return response()->json([
            'recorrido' => array_merge($this->datosDeRecorrido($recorrido), ['coordenadas' => $coordenadas->values()]),
        ]);
    }

    /**
     * Programaciones que aplican hoy y cuyo conductor del día es este conductor.
     *
     * @return Collection<int, Programacion>
     */
    private function programacionesDeHoy(int $conductorId, string $hoy): Collection
    {
        return Programacion::with(self::RELACIONES_PROGRAMACION)
            ->where('estado', '!=', Programacion::ESTADO_FINALIZADA)
            ->whereDate('fecha_inicio', '<=', $hoy)
            ->whereDate('fecha_termino', '>=', $hoy)
            ->where(function ($consulta) use ($conductorId, $hoy) {
                $consulta->where('conductor_id', $conductorId)
                    ->orWhereHas('recorridos', fn ($dias) => $dias->where('conductor_id', $conductorId)->whereDate('fecha_ejecucion', $hoy));
            })
            ->get()
            ->each(fn (Programacion $programacion) => $this->usarPersonalDelDia($programacion, $hoy))
            ->filter(fn (Programacion $programacion) => (int) $programacion->conductor_id === $conductorId)
            ->filter(fn (Programacion $programacion) => $this->correEseDia($programacion, $hoy))
            ->sortBy(fn (Programacion $programacion) => $programacion->turno?->hora_inicio)
            ->values();
    }

    /**
     * Si el día de la semana está entre los días de la programación y ese día no se eliminó desde Programación
     * (un feriado o un vehículo inactivo no la ocultan: se muestran con su motivo de bloqueo).
     */
    private function correEseDia(Programacion $programacion, string $fecha): bool
    {
        $dias = array_map(fn (string $dia) => Str::ascii(mb_strtolower($dia)), (array) $programacion->dias_semana);

        return in_array(Str::ascii(mb_strtolower(Carbon::parse($fecha)->locale('es')->dayName)), $dias, true)
            && $this->tieneEseDia($programacion, $fecha);
    }

    private function yaIniciada(Programacion $programacion, string $hoy): bool
    {
        return Recorrido::where('programacion_id', $programacion->id)
            ->whereDate('fecha_ejecucion', $hoy)
            ->where('estado', '!=', 'pendiente')
            ->exists();
    }

    /**
     * @param  iterable<Personal>  $ayudantes
     * @return Collection<int, array<string, mixed>>
     */
    private function personalConAsistencia(?Personal $conductorDelDia, iterable $ayudantes, int $yoId, string $hoy): Collection
    {
        $personal = collect();

        if ($conductorDelDia) {
            $personal->push([
                'id' => $conductorDelDia->id,
                'nombre' => $conductorDelDia->nombre_legible,
                'rol' => 'conductor',
                'es_usuario_actual' => $conductorDelDia->id === $yoId,
                'asistio' => $this->asistioHoy($conductorDelDia->id, $hoy),
            ]);
        }

        foreach ($ayudantes as $ayudante) {
            $personal->push([
                'id' => $ayudante->id,
                'nombre' => $ayudante->nombre_legible,
                'rol' => 'ayudante',
                'es_usuario_actual' => $ayudante->id === $yoId,
                'asistio' => $this->asistioHoy($ayudante->id, $hoy),
            ]);
        }

        return $personal;
    }

    /**
     * @param  array<string, mixed>  $respuesta
     * @return array<string, mixed>
     */
    private function respuestaConRecorrido(array $respuesta, Recorrido $recorrido, Personal $conductor, string $hoy, string $motivo): array
    {
        $personal = $this->personalConAsistencia($recorrido->conductor, $recorrido->ayudantes, $conductor->id, $hoy);

        // La programación se muestra con el turno y el vehículo de este día (un cambio individual pudo cambiarlos)
        $programacion = $recorrido->programacion;
        $programacion->setRelation('turno', $recorrido->turno);
        $programacion->setRelation('vehiculo', $recorrido->vehiculo);

        return array_merge($respuesta, [
            'hay_programacion' => true,
            'programacion' => $this->datosDeProgramacion($programacion),
            'recorrido' => $this->datosDeRecorrido($recorrido),
            'personal' => $personal->values(),
            'todos_asistieron' => $personal->every(fn (array $persona) => $persona['asistio']),
            'puede_iniciar' => false,
            'motivo' => $motivo,
        ]);
    }

    private function rechazarSiNoEsSuyo(Request $request, Recorrido $recorrido): ?JsonResponse
    {
        if ((int) $recorrido->conductor_id !== $request->user()->id) {
            return response()->json(['mensaje' => 'Este recorrido no te pertenece.'], 403);
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function datosDeProgramacion(Programacion $programacion): array
    {
        return [
            'id' => $programacion->id,
            'estado' => $programacion->estado,
            'fecha_inicio' => $programacion->fecha_inicio?->toDateString(),
            'fecha_termino' => $programacion->fecha_termino?->toDateString(),
            'dias_semana' => array_values((array) $programacion->dias_semana),
            'zona' => $programacion->zona ? ['id' => $programacion->zona->id, 'nombre' => $programacion->zona->nombre] : null,
            'vehiculo' => $this->datosDeVehiculo($programacion->vehiculo),
            'turno' => $this->datosDeTurno($programacion->turno),
            'ayudantes' => $programacion->ayudantes->map(fn (Personal $ayudante) => [
                'id' => $ayudante->id,
                'nombre' => $ayudante->nombre_legible,
            ])->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function datosDeRecorrido(Recorrido $recorrido): array
    {
        $programacion = $recorrido->programacion;

        return [
            'id' => $recorrido->id,
            'programacion_id' => $recorrido->programacion_id,
            'fecha' => $recorrido->fecha_ejecucion?->toDateString(),
            'estado' => $recorrido->estado,
            'hora_inicio' => $recorrido->hora_inicio_real?->toIso8601String(),
            'hora_fin' => $recorrido->hora_fin_real?->toIso8601String(),
            'observacion' => $recorrido->observacion,
            'zona' => $programacion?->zona ? ['id' => $programacion->zona->id, 'nombre' => $programacion->zona->nombre] : null,
            'vehiculo' => $this->datosDeVehiculo($recorrido->vehiculo),
            'turno' => $this->datosDeTurno($recorrido->turno),
            'ayudantes' => $recorrido->ayudantes->map(fn (Personal $ayudante) => [
                'id' => $ayudante->id,
                'nombre' => $ayudante->nombre_legible,
            ])->values(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function datosDeVehiculo(?Vehiculo $vehiculo): ?array
    {

        return $vehiculo ? ['id' => $vehiculo->id, 'nombre' => $vehiculo->nombre, 'placa' => $vehiculo->placa] : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function datosDeTurno(?Turno $turno): ?array
    {

        return $turno ? [
            'id' => $turno->id,
            'nombre' => $turno->nombre,
            'hora_inicio' => substr((string) $turno->hora_inicio, 0, 5),
            'hora_fin' => substr((string) $turno->hora_fin, 0, 5),
        ] : null;
    }
}
