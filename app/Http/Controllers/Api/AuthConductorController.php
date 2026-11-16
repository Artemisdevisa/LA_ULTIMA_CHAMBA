<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Personal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Inicio y cierre de sesión de la app móvil del conductor, con tokens de Sanctum.
 */
class AuthConductorController extends Controller
{
    public const NOMBRE_TOKEN = 'app-movil';

    public function login(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $personal = Personal::with('funcion')->where('email', $datos['email'])->first();

        if (! $personal || ! $personal->password || ! Hash::check($datos['password'], $personal->password)) {
            return response()->json(['mensaje' => 'Correo o contraseña incorrectos.'], 401);
        }

        if (! $personal->activo) {
            return response()->json(['mensaje' => 'Tu cuenta está desactivada. Comunícate con el administrador.'], 403);
        }

        if (! $personal->funcion?->activo) {
            return response()->json(['mensaje' => 'Tu función está desactivada. Comunícate con el administrador.'], 403);
        }

        if (! $personal->funcion->acceso_app) {
            return response()->json(['mensaje' => 'Tu función no tiene acceso a la aplicación móvil.'], 403);
        }

        // Una sola sesión activa de la app por persona
        $personal->tokens()->where('name', self::NOMBRE_TOKEN)->delete();

        return response()->json([
            'mensaje' => 'Sesión iniciada correctamente.',
            'token' => $personal->createToken(self::NOMBRE_TOKEN)->plainTextToken,
            'conductor' => self::datosDelPersonal($personal),
        ]);
    }

    public function yo(Request $request): JsonResponse
    {
        return response()->json(['conductor' => self::datosDelPersonal($request->user()->load('funcion'))]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['mensaje' => 'Sesión cerrada correctamente.']);
    }

    /**
     * @return array<string, mixed>
     */
    public static function datosDelPersonal(Personal $personal): array
    {
        return [
            'id' => $personal->id,
            'nombre' => $personal->nombre_legible,
            'dni' => $personal->dni,
            'email' => $personal->email,
            'telefono' => $personal->telefono,
            'funcion' => $personal->funcion?->nombre,
            'foto' => $personal->urlImagen(),
        ];
    }
}
