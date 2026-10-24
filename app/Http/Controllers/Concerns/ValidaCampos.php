<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Permite validar un solo campo de un formulario mientras el usuario lo llena (al salir del campo),
 * con las mismas reglas del guardado. El controlador solo indica sus reglas por campo.
 *
 * Se usa junto con el componente <x-validacion-en-vivo>.
 */
trait ValidaCampos
{
    /**
     * Reglas de cada campo del formulario. Con $id se piden las de la edición de ese registro
     * (por ejemplo, para que una placa no choque consigo misma).
     *
     * @return array<string, mixed>
     */
    abstract protected function reglasPorCampo(?int $id = null): array;

    /**
     * Deja el valor como lo guardará el controlador (por ejemplo, la placa en mayúsculas).
     */
    protected function normalizarCampo(string $campo, mixed $valor): mixed
    {
        return is_string($valor) ? trim($valor) : $valor;
    }

    public function validarCampo(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'campo' => ['required', 'string'],
            'valor' => ['nullable'],
            'id' => ['nullable', 'integer'],
        ]);

        $reglas = $this->reglasPorCampo($datos['id'] ?? null);

        abort_unless(array_key_exists($datos['campo'], $reglas), 422, 'Campo no válido.');

        $campo = $datos['campo'];
        $validador = Validator::make(
            [$campo => $this->normalizarCampo($campo, $datos['valor'] ?? null)],
            [$campo => $reglas[$campo]],
        );

        return response()->json([
            'valido' => $validador->passes(),
            'mensaje' => $validador->errors()->first($campo) ?: null,
        ]);
    }
}
