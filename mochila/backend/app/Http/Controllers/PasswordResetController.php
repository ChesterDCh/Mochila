<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * «¿Olvidaste tu contraseña?»: envía por correo un enlace al SPA
 * (/restablecer-contrasena) y luego guarda la nueva contraseña. También sirve
 * para que una cuenta creada con Google/Facebook defina su primera contraseña.
 */
class PasswordResetController extends Controller
{
    /**
     * POST /api/auth/forgot-password
     */
    public function forgot(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|string|email',
        ]);

        // Misma respuesta exista o no el correo, para no revelar qué cuentas
        // hay registradas. El broker ya limita un envío por minuto por usuario.
        try {
            Password::sendResetLink(['email' => $validated['email']]);
        } catch (TransportExceptionInterface $e) {
            report($e);

            return response()->json([
                'message' => 'No pudimos enviar el correo en este momento. Inténtalo más tarde.',
            ], 503);
        }

        return response()->json([
            'message' => 'Si el correo está registrado, te enviamos un enlace para restablecer la contraseña.',
        ]);
    }

    /**
     * POST /api/auth/reset-password
     */
    public function reset(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'email' => 'required|string|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $status = Password::reset($validated, function (User $user, string $password) {
            $user->forceFill(['password' => $password])->save();

            // Cierra las sesiones abiertas: quien pidió el cambio puede
            // sospechar que alguien más conoce su contraseña
            $user->tokens()->delete();
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => ['El enlace no es válido o ya caducó. Solicita uno nuevo.'],
            ]);
        }

        return response()->json([
            'message' => 'Contraseña restablecida. Ya puedes iniciar sesión.',
        ]);
    }
}
