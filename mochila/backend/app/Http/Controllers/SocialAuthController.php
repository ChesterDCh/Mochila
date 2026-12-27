<?php

namespace App\Http\Controllers;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/**
 * Registro e inicio de sesión con redes sociales (Google, Facebook).
 *
 * Flujo stateless para la API: el SPA pide la URL de autorización, el
 * proveedor devuelve el ?code a una ruta del SPA y este lo canjea aquí por
 * el mismo token Sanctum que entrega el login con contraseña. El parámetro
 * `state` lo genera y lo verifica el SPA (protección CSRF del OAuth).
 */
class SocialAuthController extends Controller
{
    public const PROVIDERS = ['google', 'facebook'];

    /**
     * Proveedores con credenciales configuradas en el .env
     * GET /api/auth/social/providers
     */
    public function providers()
    {
        return response()->json([
            'providers' => array_values(array_filter(
                self::PROVIDERS,
                fn (string $provider) => $this->isEnabled($provider)
            )),
        ]);
    }

    /**
     * URL de autorización del proveedor
     * GET /api/auth/{provider}/redirect?state=...
     */
    public function redirect(Request $request, string $provider)
    {
        $this->ensureEnabled($provider);

        $validated = $request->validate([
            'state' => 'required|string|max:100',
        ]);

        $url = Socialite::driver($provider)
            ->stateless()
            ->with(['state' => $validated['state']])
            ->redirect()
            ->getTargetUrl();

        return response()->json(['url' => $url]);
    }

    /**
     * Canjea el código del proveedor por un token de la API
     * POST /api/auth/{provider}/callback
     */
    public function callback(Request $request, string $provider)
    {
        $this->ensureEnabled($provider);

        $request->validate([
            'code' => 'required|string',
        ]);

        try {
            // Socialite lee el ?code (aquí en el body) de la petición actual
            $socialUser = Socialite::driver($provider)->stateless()->user();
        } catch (Throwable $e) {
            report($e);
            throw ValidationException::withMessages([
                'provider' => ['No pudimos validar tu cuenta de '.ucfirst($provider).'. Inténtalo de nuevo.'],
            ]);
        }

        if (! $socialUser->getEmail()) {
            throw ValidationException::withMessages([
                'provider' => ['Tu cuenta de '.ucfirst($provider).' no comparte un correo electrónico.'],
            ]);
        }

        $user = $this->findOrCreateUser($provider, $socialUser);

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['Esta cuenta ha sido desactivada.'],
            ]);
        }

        return response()->json([
            'message' => 'Login exitoso',
            'user' => $user->load('roles'),
            'token' => $user->createToken('auth_token')->plainTextToken,
        ]);
    }

    private function findOrCreateUser(string $provider, $socialUser): User
    {
        $account = SocialAccount::where('provider', $provider)
            ->where('provider_id', $socialUser->getId())
            ->first();

        if ($account) {
            return $account->user;
        }

        return DB::transaction(function () use ($provider, $socialUser) {
            // Si ya existe una cuenta con ese correo (registrada con contraseña
            // o con otra red social) se vincula; si no, se crea sin contraseña.
            $user = User::where('email', $socialUser->getEmail())->first();

            if ($user && $provider === 'google' && ($socialUser->user['email_verified'] ?? true) === false) {
                throw ValidationException::withMessages([
                    'provider' => ['Verifica tu correo en Google antes de vincularlo a tu cuenta.'],
                ]);
            }

            if (! $user) {
                $user = User::create([
                    'name' => $socialUser->getName() ?: $socialUser->getNickname() ?: $socialUser->getEmail(),
                    'email' => $socialUser->getEmail(),
                    'password' => null,
                    'avatar_url' => $socialUser->getAvatar(),
                    'is_active' => true,
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();

                // Igual que el registro público: siempre cuentas de cliente
                $user->assignRole('cliente');
            }

            $user->socialAccounts()->create([
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
            ]);

            return $user;
        });
    }

    private function isEnabled(string $provider): bool
    {
        return in_array($provider, self::PROVIDERS, true)
            && filled(config("services.$provider.client_id"))
            && filled(config("services.$provider.client_secret"));
    }

    private function ensureEnabled(string $provider): void
    {
        abort_unless($this->isEnabled($provider), 404, 'Proveedor no disponible');
    }
}
