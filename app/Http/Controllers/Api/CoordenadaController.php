<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CoordenadaRecorrido;
use App\Models\Recorrido;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CoordenadaController extends Controller
{
    /**
     * Guarda una nueva coordenada GPS para un recorrido en curso.
     */
    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'recorrido_id' => ['required', 'integer', 'exists:recorridos,id'],
            'latitud' => ['required', 'numeric', 'between:-90,90'],
            'longitud' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $recorrido = Recorrido::findOrFail($datos['recorrido_id']);

        if ($recorrido->estado !== 'en_curso') {
            return response()->json([
                'mensaje' => 'No se pueden registrar coordenadas para un recorrido que no esté en curso.',
                'error' => 'Recorrido no está en curso',
                'estado_actual' => $recorrido->estado,
            ], 403);
        }

        $coordenada = CoordenadaRecorrido::create([
            'recorrido_id' => $recorrido->id,
            'latitud' => $datos['latitud'],
            'longitud' => $datos['longitud'],
            'registrado_en' => now(),
        ]);

        return response()->json([
            'mensaje' => 'Coordenada GPS registrada correctamente.',
            'datos' => $coordenada,
        ], 201);
    }
}
