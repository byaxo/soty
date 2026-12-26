<?php

namespace App\Providers;

use App\Support\Period;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        // Longitud antes que símbolos raros, y nada que ya circule en filtraciones.
        Password::defaults(fn () => Password::min(12)->uncompromised());

        Route::bind('period', fn (string $key) => Period::parse($key) ?? abort(404));
    }
}
