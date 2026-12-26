<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Http\Responses\PasswordResetLinkResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, PasswordResetLinkResponse::class);
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class, PasswordResetLinkResponse::class);
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::loginView('auth.login');
        Fortify::registerView('auth.register');
        Fortify::requestPasswordResetLinkView('auth.forgot-password');
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::twoFactorChallengeView('auth.two-factor-challenge');
        Fortify::confirmPasswordView('auth.confirm-password');

        // Contra la fuerza bruta: 5 intentos por correo e IP, y 20 por IP aunque cambie de correo.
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

        RateLimiter::for('search', fn (Request $request) => Limit::perMinute(60)->by('search|'.($request->user()?->getKey() ?? $request->ip())));
        RateLimiter::for('covers', fn (Request $request) => Limit::perMinute(300)->by('covers|'.($request->user()?->getKey() ?? $request->ip())));
    }
}
