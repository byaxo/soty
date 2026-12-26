<?php

namespace App\Providers;

use App\Support\Catalog\Deezer;
use App\Support\Catalog\Source;
use App\Support\Catalog\Spotify;
use App\Support\Period;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Con las claves de Spotify, todo sale de Spotify; sin ellas, de Deezer.
        $this->app->bind(Source::class, function () {
            ['id' => $id, 'secret' => $secret, 'market' => $market] = config('services.spotify');

            return filled($id) && filled($secret) ? new Spotify($id, $secret, $market) : new Deezer;
        });
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        // Longitud antes que símbolos raros, y nada que ya circule en filtraciones.
        Password::defaults(fn () => Password::min(12)->uncompromised());

        Route::bind('period', fn (string $key) => Period::parse($key) ?? abort(404));
    }
}
