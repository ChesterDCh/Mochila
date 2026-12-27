<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Enlaces de descarga: por usuario (minuto y día) y por IP, contra descargas masivas
        RateLimiter::for('downloads', function (Request $request) {
            $limits = config('downloads.limits');
            $tooMany = fn () => response()->json([
                'message' => 'Demasiadas descargas seguidas. Espera un momento e inténtalo de nuevo.',
                'code' => 'too_many_downloads',
            ], 429);

            return [
                Limit::perMinute($limits['per_minute'])->by('user:'.$request->user()?->id)->response($tooMany),
                Limit::perDay($limits['per_day'])->by('user-day:'.$request->user()?->id)->response($tooMany),
                Limit::perMinute($limits['per_ip_minute'])->by('ip:'.$request->ip())->response($tooMany),
            ];
        });
    }
}
