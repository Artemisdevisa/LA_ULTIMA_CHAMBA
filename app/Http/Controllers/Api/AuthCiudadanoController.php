<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Registro, inicio y cierre de sesión del ciudadano en la app móvil, con tokens de Sanctum.
 */
class AuthCiudadanoController extends Controller
{
    public const NOMBRE_TOKEN = 'app-ciudadano';

    public function registro(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'dni' => ['required', 'digits:8', Rule::unique('users', 'dni')],
            'nombres' => ['required', 'string', 'max:80'],
            'apellidos' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'zona_id' => ['required', 'integer', Rule::exists('zonas', 'id')->where('estado', true)],
        ], [
            'dni.digits' => 'El DNI debe tener 8 dígitos.',
            'dni.unique' => 'Ya existe una cuenta con este DNI.',
            'email.unique' => 'Este correo ya está registrado.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'zona_id.required' => 'Selecciona tu zona.',
            'zona_id.exists' => 'La zona seleccionada no está disponible.',
        ]);

        $zona = Zona::findOrFail($datos['zona_id']);

        $ciudadano = User::create([
            'name' => trim($datos['nombres']).' '.trim($datos['apellidos']),
            'dni' => $datos['dni'],
            'email' => mb_strtolower(trim($datos['email'])),
            'password' => $datos['password'],
            'activo' => true,
            'zona_id' => $zona->id,
            'distrito_id' => $zona->distrito_id,
        ]);

        return response()->json([
            'mensaje' => 'Cuenta creada correctamente.',
            'token' => $ciudadano->createToken(self::NOMBRE_TOKEN)->plainTextToken,
            'ciudadano' => self::datosDelCiudadano($ciudadano),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $ciudadano = User::where('email', mb_strtolower(trim($datos['email'])))->first();

        if (! $ciudadano || ! Hash::check($datos['password'], $ciudadano->password)) {
            return response()->json(['mensaje' => 'Correo o contraseña incorrectos.'], 401);
        }

        if (! $ciudadano->activo) {
            return response()->json(['mensaje' => 'Tu cuenta está desactivada. Comunícate con la municipalidad.'], 403);
        }

        // Una sola sesión activa de la app por ciudadano
        $ciudadano->tokens()->where('name', self::NOMBRE_TOKEN)->delete();

        return response()->json([
            'mensaje' => 'Sesión iniciada correctamente.',
            'token' => $ciudadano->createToken(self::NOMBRE_TOKEN)->plainTextToken,
            'ciudadano' => self::datosDelCiudadano($ciudadano),
        ]);
    }

    public function yo(Request $request): JsonResponse
    {
        return response()->json(['ciudadano' => self::datosDelCiudadano($request->user())]);
    }

    /**
     * Cambia la zona del ciudadano (por ejemplo, después de encontrarla con su ubicación).
     */
    public function cambiarZona(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'zona_id' => ['required', 'integer', Rule::exists('zonas', 'id')->where('estado', true)],
        ], [
            'zona_id.exists' => 'La zona seleccionada no está disponible.',
        ]);

        $zona = Zona::findOrFail($datos['zona_id']);
        $ciudadano = $request->user();
        $ciudadano->update(['zona_id' => $zona->id, 'distrito_id' => $zona->distrito_id]);

        return response()->json([
            'mensaje' => 'Zona actualizada correctamente.',
            'ciudadano' => self::datosDelCiudadano($ciudadano->fresh()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['mensaje' => 'Sesión cerrada correctamente.']);
    }

    /**
     * @return array<string, mixed>
     */
    public static function datosDelCiudadano(User $ciudadano): array
    {
        $ciudadano->loadMissing('zona');

        return [
            'id' => $ciudadano->id,
            'nombre' => $ciudadano->name,
            'dni' => $ciudadano->dni,
            'email' => $ciudadano->email,
            'telefono' => $ciudadano->telefono,
            'zona' => $ciudadano->zona ? ['id' => $ciudadano->zona->id, 'nombre' => $ciudadano->zona->nombre] : null,
        ];
    }
}
