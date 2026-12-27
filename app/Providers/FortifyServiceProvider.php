<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\UpdateUserPassword;
use App\Http\Responses\RegisterResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RegisterResponseContract::class, RegisterResponse::class);
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);

        Fortify::loginView('auth.login');
        Fortify::registerView('auth.register');
        Fortify::twoFactorChallengeView('auth.two-factor-challenge');
        Fortify::confirmPasswordView('auth.confirm-password');

        // Contra la fuerza bruta: 5 intentos por usuario e IP, y 20 por IP aunque cambie de usuario.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request)),
            Limit::perMinute(20)->by('login|'.$request->ip()),
        ]);

        RateLimiter::for('two-factor', fn (Request $request) => [
            Limit::perMinute(5)->by('2fa|'.$request->session()->get('login.id')),
            Limit::perMinute(10)->by('2fa|'.$request->ip()),
        ]);

        // Registro, recuperación, cambio de contraseña, segundo paso y borrado de cuenta.
        RateLimiter::for('account', fn (Request $request) => $request->isMethodSafe()
            ? Limit::none()
            : Limit::perMinute(20)->by('account|'.($request->user()?->getKey() ?? $request->ip())));

        RateLimiter::for('rankings', fn (Request $request) => $request->isMethodSafe()
            ? Limit::none()
            : Limit::perMinute(30)->by('rankings|'.$request->user()->getKey()));

        RateLimiter::for('social', fn (Request $request) => $request->isMethodSafe()
            ? Limit::none()
            : Limit::perMinute(30)->by('social|'.$request->user()->getKey()));

        // Pedir amistad molesta a otra persona y dice si un usuario existe: con más freno.
        RateLimiter::for('friends', fn (Request $request) => [
            Limit::perMinute(10)->by('friends|'.$request->user()->getKey()),
            Limit::perDay(100)->by('friends-day|'.$request->user()->getKey()),
        ]);

        RateLimiter::for('search', fn (Request $request) => Limit::perMinute(60)->by('search|'.($request->user()?->getKey() ?? $request->ip())));
        RateLimiter::for('covers', fn (Request $request) => $request->user()
            // Un perfil con muchos tops enseña cientos de portadas.
            ? Limit::perMinute(1200)->by('covers|'.$request->user()->getKey())
            : Limit::perMinute(300)->by('covers|'.$request->ip()));
    }
}
