<?php

namespace App\Providers;

use App\Support\Catalog\Deezer;
use App\Support\Catalog\FullIndex;
use App\Support\Catalog\MusicBrainz;
use App\Support\Catalog\SongIndex;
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
        $this->app->singleton(SongIndex::class, fn () => new SongIndex(config('soty.index')));
        $this->app->singleton(FullIndex::class, fn () => new FullIndex(config('soty.full')));

        // El catálogo abierto, salvo que se elija otro.
        $this->app->bind(Source::class, function () {
            ['id' => $id, 'secret' => $secret, 'market' => $market] = config('services.spotify');

            return match (true) {
                filled($id) && filled($secret) => new Spotify($id, $secret, $market),
                config('soty.catalog') === 'deezer' => new Deezer,
                default => new MusicBrainz($this->app->make(SongIndex::class), $this->app->make(FullIndex::class)),
            };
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
