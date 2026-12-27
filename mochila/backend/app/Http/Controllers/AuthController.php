<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Registrar un nuevo usuario
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        // El registro público siempre crea cuentas de cliente; los roles de
        // administrador/moderador solo los asigna un administrador desde el
        // panel (UserController::updateRole).
        $user->assignRole('cliente');

        return response()->json([
            'message' => 'Usuario registrado exitosamente',
            'user' => $user->load('roles'),
            'token' => $user->createToken('auth_token')->plainTextToken
        ], 201);
    }

    /**
     * Login de usuario
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Las credenciales proporcionadas son incorrectas.'],
            ]);
        }

        if (!$user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['Esta cuenta ha sido desactivada.'],
            ]);
        }

        return response()->json([
            'message' => 'Login exitoso',
            'user' => $user->load('roles'),
            'token' => $user->createToken('auth_token')->plainTextToken
        ]);
    }

    /**
     * Obtener usuario actual
     */
    public function me(Request $request)
    {
        $user = $request->user();
        
        // Cargar roles y todos los permisos (incluyendo los heredados de roles)
        $user->load('roles');
        $user->setRelation('permissions', $user->getAllPermissions());

        return response()->json([
            'user' => $user
        ]);
    }

    /**
     * Logout del usuario
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout exitoso'
        ]);
    }

    /**
     * Refrescar token
     */
    public function refresh(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Token refrescado',
            'token' => $request->user()->createToken('auth_token')->plainTextToken
        ]);
    }
}
