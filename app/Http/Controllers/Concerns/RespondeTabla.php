<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait RespondeTabla
{
    /** @return array<string, mixed> */
    private function fechasTabla(Model $registro): array
    {
        return [
            'creacion' => [
                'mostrar' => $registro->created_at?->format('d/m/Y H:i') ?? '',
                'ordenar' => $registro->created_at?->getTimestamp() ?? 0,
            ],
            'actualizacion' => [
                'mostrar' => $registro->updated_at?->format('d/m/Y H:i') ?? '',
                'ordenar' => $registro->updated_at?->getTimestamp() ?? 0,
            ],
        ];
    }

    private function responderPanel(Request $request, string $mensaje, ?string $ruta = null, int $estado = 200): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $mensaje], $estado);
        }

        return ($ruta ? redirect()->route($ruta) : back())
            ->with($estado >= 400 ? 'error' : 'exito', $mensaje);
    }
}
