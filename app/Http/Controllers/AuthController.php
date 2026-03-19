<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Inscripcion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Registrar un nuevo usuario e inscripción
     */
    public function register(Request $request)
    {
        try {
            $validated = $request->validate([
                'name'                  => 'required|string|max:255',
                'email'                 => 'required|email|unique:users',
                'password'              => 'required|string|min:8|confirmed',
                'institucion'           => 'required|string|max:255',
                'nivel'                 => 'required|in:preparatoria,universidad',
                'licenciatura'          => 'required|string|max:255',
                'semestre'              => 'nullable|integer|min:1|max:12',
                'tipo_inscripcion'      => 'required|in:asistente,participante_activo,experiencia_total,admin',
            ]);

            $isAdminRegistration = $validated['tipo_inscripcion'] === 'admin';

            // Crear usuario
            $user = User::create([
                'name'              => $validated['name'],
                'email'             => $validated['email'],
                'password'          => Hash::make($validated['password']),
                'institucion'       => $validated['institucion'],
                'nivel'             => $validated['nivel'],
                'licenciatura'      => $validated['licenciatura'],
                'semestre'          => $validated['semestre'] ?? null,
                'tipo_inscripcion'  => $validated['tipo_inscripcion'],
                'rol'               => $isAdminRegistration ? 'admin' : 'alumno',
            ]);

            if (!$isAdminRegistration) {
                $monto = $this->calcularMonto($validated['tipo_inscripcion'], $validated['nivel']);

                Inscripcion::create([
                    'user_id'     => $user->id,
                    'tipo'        => $validated['tipo_inscripcion'],
                    'nivel'       => $validated['nivel'],
                    'monto'       => $monto,
                    'estado'      => 'pendiente',
                ]);
            }

            // Generar token
            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'token' => $token,
                'user'  => $this->formatUser($user),
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'errors' => ['general' => [$e->getMessage()]],
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Iniciar sesión
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Las credenciales proporcionadas son incorrectas.'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => $this->formatUser($user),
        ]);
    }

    /**
     * Obtener usuario autenticado
     */
    public function me(Request $request)
    {
        return response()->json($this->formatUser($request->user()));
    }

    /**
     * Cerrar sesión
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    /**
     * Calcular monto de inscripción según tipo y nivel
     */
    private function calcularMonto(string $tipo, string $nivel): float
    {
        $precios = [
            'asistente' => [
                'preparatoria' => 150,
                'universidad'  => 300,
            ],
            'participante_activo' => [
                'preparatoria' => 450,
                'universidad'  => 450,
            ],
            'experiencia_total' => [
                'preparatoria' => 600,
                'universidad'  => 600,
            ],
        ];

        return $precios[$tipo][$nivel] ?? 0;
    }

    /**
     * Formatear datos del usuario (sin campos sensibles)
     */
    private function formatUser(User $user): array
    {
        return [
            'id'               => $user->id,
            'name'             => $user->name,
            'email'            => $user->email,
            'institucion'      => $user->institucion,
            'nivel'            => $user->nivel,
            'licenciatura'     => $user->licenciatura,
            'semestre'         => $user->semestre,
            'tipo_inscripcion' => $user->tipo_inscripcion,
            'rol'              => $user->rol,
            'created_at'       => $user->created_at,
        ];
    }
}
