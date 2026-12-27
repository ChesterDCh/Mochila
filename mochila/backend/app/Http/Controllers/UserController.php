<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class UserController extends Controller
{
    /**
     * Verifica que el usuario autenticado sea administrador.
     * La gestión de usuarios (ver, crear, editar, eliminar, resetear
     * contraseña) es exclusiva del rol administrador.
     */
    private function denyIfNotAdmin(Request $request)
    {
        if (!$request->user()->hasRole('administrador')) {
            return response()->json([
                'message' => 'Solo administradores pueden gestionar usuarios'
            ], 403);
        }

        return null;
    }

    /**
     * Listar usuarios, con filtros opcionales (Solo Admin)
     * GET /api/users
     */
    public function index(Request $request)
    {
        if ($response = $this->denyIfNotAdmin($request)) {
            return $response;
        }

        // Los proveedores sociales permiten mostrar cómo se registró cada usuario
        $query = User::with(['roles:name', 'socialAccounts:id,user_id,provider']);

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role = $request->query('role')) {
            $query->whereHas('roles', fn ($q) => $q->where('name', $role));
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $users = $query->paginate(15)->withQueryString();

        return response()->json([
            'message' => 'Usuarios obtenidos exitosamente',
            'data' => $users
        ]);
    }

    /**
     * Ver un usuario específico (Solo Admin)
     * GET /api/users/{id}
     */
    public function show(Request $request, User $user)
    {
        if ($response = $this->denyIfNotAdmin($request)) {
            return $response;
        }

        return response()->json([
            'message' => 'Usuario obtenido exitosamente',
            'data' => $user->load('roles')
        ]);
    }

    /**
     * Crear usuario (Solo Admin)
     * POST /api/users
     */
    public function store(Request $request)
    {
        if ($response = $this->denyIfNotAdmin($request)) {
            return $response;
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|in:administrador,moderador',
            'is_active' => 'sometimes|boolean',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_active' => $validated['is_active'] ?? true,
        ]);

        $user->assignRole($validated['role']);

        return response()->json([
            'message' => 'Usuario creado exitosamente',
            'data' => $user->load('roles')
        ], 201);
    }

    /**
     * Actualizar datos y rol de un usuario (Solo Admin)
     * PUT /api/users/{id}
     */
    public function update(Request $request, User $user)
    {
        if ($response = $this->denyIfNotAdmin($request)) {
            return $response;
        }

        // Un cliente (cualquier usuario sin rol de staff) no puede cambiar de rol
        $isClient = !$user->hasAnyRole(['administrador', 'moderador']);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'role' => $isClient ? 'prohibited' : 'required|in:administrador,moderador',
            'is_active' => 'sometimes|boolean',
        ], [
            'role.prohibited' => 'No se puede cambiar el rol de un cliente',
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_active' => $validated['is_active'] ?? $user->is_active,
        ]);

        if (!$isClient) {
            $user->syncRoles([$validated['role']]);
        }

        return response()->json([
            'message' => 'Usuario actualizado exitosamente',
            'data' => $user->load('roles')
        ]);
    }

    /**
     * Eliminar un usuario (Solo Admin)
     * DELETE /api/users/{id}
     */
    public function destroy(Request $request, User $user)
    {
        if ($response = $this->denyIfNotAdmin($request)) {
            return $response;
        }

        if ($user->id === $request->user()->id) {
            return response()->json([
                'message' => 'No puedes eliminar tu propia cuenta desde aquí'
            ], 422);
        }

        $user->delete();

        return response()->json([
            'message' => 'Usuario eliminado exitosamente'
        ]);
    }

    /**
     * Enviar al usuario el enlace de «¿Olvidaste tu contraseña?» (Solo Admin)
     * POST /api/users/{id}/reset-password
     *
     * Nunca se genera ni se envía una contraseña: el usuario elige la suya
     * desde el enlace. Las cuentas de Google/Facebook sin contraseña quedan
     * fuera para no abrirles un inicio de sesión que no tenían.
     */
    public function resetPassword(Request $request, User $user)
    {
        if ($response = $this->denyIfNotAdmin($request)) {
            return $response;
        }

        if (!$user->has_password) {
            return response()->json([
                'message' => 'Esta cuenta usa inicio de sesión con una red social y no tiene contraseña'
            ], 422);
        }

        try {
            $status = Password::sendResetLink(['email' => $user->email]);
        } catch (TransportExceptionInterface $e) {
            report($e);

            return response()->json([
                'message' => 'No se pudo enviar el correo en este momento. Inténtalo más tarde.'
            ], 503);
        }

        if ($status === Password::RESET_THROTTLED) {
            return response()->json([
                'message' => 'Ya se envió un enlace hace poco. Espera un minuto antes de reenviarlo.'
            ], 429);
        }

        return response()->json([
            'message' => 'Se envió al usuario un enlace para restablecer su contraseña'
        ]);
    }

    /**
     * Actualizar perfil propio
     * PUT /api/users/profile/update
     */
    public function updateProfile(Request $request)
    {
        $this->authorize('editar_perfil');

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|string|email|max:255|unique:users,email,' . $request->user()->id,
            'avatar' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('avatar')) {
            $validated['avatar_url'] = $request->file('avatar')->store('avatars', 'public');
        }
        unset($validated['avatar']);

        $request->user()->update($validated);

        return response()->json([
            'message' => 'Perfil actualizado exitosamente',
            'data' => $request->user()
        ]);
    }

    /**
     * Cambiar contraseña propia
     * PUT /api/users/profile/password
     */
    public function updatePassword(Request $request)
    {
        $this->authorize('editar_perfil');

        // Las cuentas creadas con Google/Facebook no tienen contraseña: sus
        // credenciales viven en la red social
        if (!$request->user()->has_password) {
            return response()->json([
                'message' => 'Tu cuenta usa inicio de sesión con una red social y no tiene contraseña'
            ], 422);
        }

        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if (!Hash::check($validated['current_password'], $request->user()->password)) {
            return response()->json([
                'message' => 'La contraseña actual es incorrecta'
            ], 422);
        }

        $request->user()->update(['password' => Hash::make($validated['password'])]);

        return response()->json([
            'message' => 'Contraseña actualizada exitosamente'
        ]);
    }

    /**
     * Eliminar cuenta propia
     * DELETE /api/users/account/delete
     */
    public function deleteAccount(Request $request)
    {
        $this->authorize('eliminar_cuenta');

        // Sin contraseña (cuenta de red social) no hay nada que confirmar
        $hasPassword = $request->user()->has_password;

        $validated = $request->validate([
            'password' => $hasPassword ? 'required|string' : 'nullable|string',
        ]);

        if ($hasPassword && !\Illuminate\Support\Facades\Hash::check($validated['password'], $request->user()->password)) {
            return response()->json([
                'message' => 'Contraseña incorrecta'
            ], 401);
        }

        $request->user()->delete();

        return response()->json([
            'message' => 'Cuenta eliminada exitosamente'
        ]);
    }

    /**
     * Bloquear/Desbloquear usuario (Solo Admin)
     * PATCH /api/users/{id}/toggle-status
     */
    public function toggleStatus(Request $request, User $user)
    {
        if ($response = $this->denyIfNotAdmin($request)) {
            return $response;
        }

        $user->update([
            'is_active' => !$user->is_active
        ]);

        return response()->json([
            'message' => 'Estado del usuario actualizado',
            'data' => $user
        ]);
    }
}
