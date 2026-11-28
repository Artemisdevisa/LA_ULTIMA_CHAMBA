<?php

namespace App\Http\Controllers;

use App\Models\Resena;
use App\Models\Zona;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Reseñas que los ciudadanos dejan desde la app móvil al calificar un recorrido. En el panel solo
 * se consultan: la pantalla carga la tabla y las tarjetas de resumen por JSON desde esta misma ruta.
 */
class ResenaController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if (! $request->expectsJson()) {
            return view('panel.resenas.Index', [
                'resumen' => Resena::resumen(),
                'zonas' => Zona::orderBy('nombre')->get(['id', 'nombre']),
            ]);
        }

        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'zona_id' => ['nullable', 'integer'],
            'calificacion' => ['nullable', 'integer', 'between:1,5'],
        ]);

        $resenas = Resena::query()
            ->with(['usuario', 'zona', 'recorrido.turno'])
            ->when($filtros['buscar'] ?? null, fn ($consulta, string $texto) => $consulta->buscar($texto))
            ->when($filtros['zona_id'] ?? null, fn ($consulta, int $zonaId) => $consulta->where('zona_id', $zonaId))
            ->when($filtros['calificacion'] ?? null, fn ($consulta, int $estrellas) => $consulta->where('calificacion', $estrellas))
            ->orderByDesc('creado_en')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => $resenas->map(fn (Resena $resena) => $this->filaDeTabla($resena))->values(),
            'resumen' => Resena::resumen(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function filaDeTabla(Resena $resena): array
    {
        $recorrido = $resena->recorrido;

        return [
            'id' => $resena->id,
            'ciudadano' => $resena->usuario?->name ?? 'Ciudadano',
            'zona' => $resena->zona?->nombre ?? '—',
            // Ej.: "24/08/2026 · Mañana". Null si la reseña no está ligada a un recorrido.
            'recorrido' => $recorrido
                ? trim($recorrido->fecha_ejecucion?->format('d/m/Y').' · '.($recorrido->turno?->nombre ?? ''), ' ·')
                : null,
            'calificacion' => $resena->calificacion,
            'comentario' => $resena->comentario,
            'fecha' => [
                'mostrar' => $resena->creado_en?->format('d/m/Y H:i') ?? '',
                'ordenar' => $resena->creado_en?->getTimestamp() ?? 0,
            ],
        ];
    }
}
