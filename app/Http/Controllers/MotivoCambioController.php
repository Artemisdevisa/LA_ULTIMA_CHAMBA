<?php

namespace App\Http\Controllers;

use App\Models\MotivoCambio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MotivoCambioController extends Controller
{
    /**
     * La vista carga los motivos por AJAX y DataTables los pagina en el navegador.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'data' => MotivoCambio::latest()->orderByDesc('id')->get()->map(fn (MotivoCambio $motivo): array => [
                    'id' => $motivo->id,
                    'nombre' => $motivo->nombre,
                    'descripcion' => $motivo->descripcion,
                    'activo' => $motivo->activo,
                    'creacion' => [
                        'mostrar' => $motivo->created_at?->format('d/m/Y H:i') ?? '',
                        'ordenar' => $motivo->created_at?->getTimestamp() ?? 0,
                    ],
                    'actualizacion' => [
                        'mostrar' => $motivo->updated_at?->format('d/m/Y H:i') ?? '',
                        'ordenar' => $motivo->updated_at?->getTimestamp() ?? 0,
                    ],
                    'actualizar_url' => route('panel.cambios.motivos.update', $motivo),
                    'eliminar_url' => route('panel.cambios.motivos.destroy', $motivo),
                    'estado_url' => route('panel.cambios.motivos.estado', $motivo),
                ]),
            ]);
        }

        return view('panel.cambios.motivos.Index');
    }

    /**
     * Registra un nuevo motivo de cambio vía AJAX.
     */
    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:motivos_cambio,nombre'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'activo' => ['nullable', 'boolean'],
        ], [
            'nombre.required' => 'El nombre del motivo es obligatorio.',
            'nombre.unique' => 'Ya existe un motivo de cambio con este nombre.',
            'nombre.max' => 'El nombre no puede exceder los 100 caracteres.',
            'descripcion.max' => 'La descripción no puede exceder los 255 caracteres.',
        ]);

        $motivo = MotivoCambio::create([
            'nombre' => trim($datos['nombre']),
            'descripcion' => isset($datos['descripcion']) ? trim($datos['descripcion']) : null,
            'activo' => $request->boolean('activo', true),
        ]);

        return response()->json([
            'success' => true,
            'motivo' => $motivo,
            'message' => 'Motivo de cambio registrado correctamente.',
        ], 201);
    }

    /**
     * Retorna el detalle de un motivo en JSON.
     */
    public function show(MotivoCambio $motivo): JsonResponse
    {
        return response()->json([
            'success' => true,
            'motivo' => $motivo,
        ]);
    }

    /**
     * Actualiza un motivo existente vía AJAX.
     */
    public function update(Request $request, MotivoCambio $motivo): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:100',
                Rule::unique('motivos_cambio', 'nombre')->ignore($motivo->id),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'activo' => ['nullable', 'boolean'],
        ], [
            'nombre.required' => 'El nombre del motivo es obligatorio.',
            'nombre.unique' => 'Ya existe otro motivo de cambio con este nombre.',
            'nombre.max' => 'El nombre no puede exceder los 100 caracteres.',
            'descripcion.max' => 'La descripción no puede exceder los 255 caracteres.',
        ]);

        $motivo->update([
            'nombre' => trim($datos['nombre']),
            'descripcion' => isset($datos['descripcion']) ? trim($datos['descripcion']) : null,
            'activo' => $request->has('activo') ? $request->boolean('activo') : $motivo->activo,
        ]);

        return response()->json([
            'success' => true,
            'motivo' => $motivo,
            'message' => 'Motivo de cambio actualizado correctamente.',
        ]);
    }

    /**
     * Elimina un motivo vía AJAX.
     */
    public function destroy(MotivoCambio $motivo): JsonResponse
    {
        $motivo->delete();

        return response()->json([
            'success' => true,
            'message' => 'Motivo de cambio eliminado correctamente.',
        ]);
    }

    /**
     * Alterna el estado activo/inactivo de un motivo.
     */
    public function cambiarEstado(MotivoCambio $motivo): JsonResponse
    {
        $motivo->activo = ! $motivo->activo;
        $motivo->save();

        return response()->json([
            'success' => true,
            'activo' => $motivo->activo,
            'message' => $motivo->activo
                ? 'El motivo ha sido activado correctamente.'
                : 'El motivo ha sido desactivado.',
        ]);
    }
}
