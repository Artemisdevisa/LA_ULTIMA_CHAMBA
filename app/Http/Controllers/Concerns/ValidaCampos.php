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
     * (por ejemplo, para que una placa no choque consigo misma). $contexto trae lo que hay en los demás
     * campos del formulario, para las reglas que dependen de ellos (por ejemplo, la licencia solo se pide
     * si la función es Conductor).
     *
     * @param  array<string, mixed>  $contexto
     * @return array<string, mixed>
     */
    abstract protected function reglasPorCampo(?int $id = null, array $contexto = []): array;

    /**
     * Mensajes propios por regla ("campo.regla" => texto). Sin ellos se usan los de Laravel.
     *
     * @return array<string, string>
     */
    protected function mensajesDeValidacion(): array
    {
        return [];
    }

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
            'contexto' => ['nullable', 'array'],
        ]);

        $reglas = $this->reglasPorCampo($datos['id'] ?? null, $datos['contexto'] ?? []);

        abort_unless(array_key_exists($datos['campo'], $reglas), 422, 'Campo no válido.');

        $campo = $datos['campo'];
        $validador = Validator::make(
            [$campo => $this->normalizarCampo($campo, $datos['valor'] ?? null)],
            [$campo => $reglas[$campo]],
            $this->mensajesDeValidacion(),
        );

        return response()->json([
            'valido' => $validador->passes(),
            'mensaje' => $validador->errors()->first($campo) ?: null,
        ]);
    }
}
