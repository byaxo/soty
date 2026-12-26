<?php

namespace App\Support\Catalog;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Lottery;
use Illuminate\Support\Str;

/**
 * Búsqueda de canciones y portadas. Todo pasa por aquí: el navegador nunca habla con el
 * servicio de música, y a este solo le llega lo buscado, sin datos de quién busca.
 *
 * Se usa un único servicio cada vez: Spotify no permite mezclar su contenido con otros.
 */
class Catalog
{
    /** Identificador de Spotify (22) o de Deezer (32). */
    public const COVER = '/^(?:[0-9A-Za-z]{22}|[0-9a-f]{32})$/D';

    public const COVER_SIZES = [250, 500, 1000];

    /** Versiones que casi nunca son la que se busca, salvo que se pidan. */
    private const VERSIONS = '/remix|live|vivo|directo|karaoke|instrumental|acoustic|acústic|sped|slowed|cover|tribut/iu';

    private const RESULTS = 12;

    private const POPULAR = 24;

    private const MAX_COVER_BYTES = 2_000_000;

    public function __construct(private Source $source) {}

    public function name(): string
    {
        return $this->source->name();
    }

    /**
     * @return list<array{title: string, artist: string, album: string, cover: ?string}>|null null si el catálogo no responde
     */
    public function search(string $query): ?array
    {
        return $this->remember(
            hash('sha256', Str::lower(Str::squish($query))),
            fn () => $this->source->tracks($query),
            fn (Collection $songs) => $songs
                ->when(! preg_match(self::VERSIONS, $query), fn ($songs) => $songs->sortBy(fn (array $song) => preg_match(self::VERSIONS, $song['title'])))
                ->take(self::RESULTS),
        );
    }

    /**
     * Éxitos para empezar, para elegir tocando portadas. Aquí todas necesitan la suya.
     *
     * @return list<array{title: string, artist: string, album: string, cover: string}>|null
     */
    public function popular(): ?array
    {
        return $this->remember('popular', $this->source->popular(...), fn (Collection $songs) => $songs->whereNotNull('cover')->take(self::POPULAR));
    }

    /**
     * Pide canciones al servicio, las limpia y las guarda un día. Los fallos no se guardan.
     *
     * @param  Closure(): ?array  $fetch
     * @param  Closure(Collection): Collection  $choose
     */
    private function remember(string $key, Closure $fetch, Closure $choose): ?array
    {
        $key = 'catalog:'.$this->name().':'.$key;

        if (is_array($cached = Cache::get($key))) {
            return $cached;
        }

        try {
            $tracks = $fetch();
        } catch (ConnectionException) {
            return null;
        }

        if ($tracks === null) {
            return null;
        }

        $songs = $choose(collect($tracks)
            ->map(fn (array $track) => [
                'title' => $this->text($track['title']),
                'artist' => $this->text($track['artist']),
                'album' => $this->text($track['album']),
                'cover' => is_string($track['cover']) && $this->source->owns($track['cover']) ? $track['cover'] : null,
            ])
            ->filter(fn (array $song) => $song['title'] !== '' && $song['artist'] !== '')
            ->unique(fn (array $song) => Str::lower($song['title'].'|'.$song['artist'])))
            ->values()->all();

        Cache::put($key, $songs, now()->addDay());
        $this->sweep();

        return $songs;
    }

    /**
     * Descarga una portada sin guardarla. La dirección sale de un identificador validado y
     * de un servidor conocido: nadie puede hacer que el nuestro visite otra web.
     */
    public function coverImage(string $cover, int $size): ?string
    {
        if (! $this->source->owns($cover) || ! in_array($size, self::COVER_SIZES, true)) {
            return null;
        }

        try {
            $url = $this->source->imageUrl($cover, $size);
            $response = $url === null ? null : Http::timeout(6)->connectTimeout(2)->withoutRedirecting()->get($url);
        } catch (ConnectionException) {
            return null;
        }

        $image = $response?->ok() ? $response->body() : '';

        return str_starts_with($image, "\xFF\xD8\xFF") && strlen($image) <= self::MAX_COVER_BYTES ? $image : null;
    }

    /** Las búsquedas son públicas: de vez en cuando se borran las caducadas para que la tabla no crezca sin fin. */
    private function sweep(): void
    {
        if (config('cache.default') === 'database') {
            Lottery::odds(1, 100)->winner(fn () => DB::table(config('cache.stores.database.table'))->where('expiration', '<=', now()->getTimestamp())->delete())->choose();
        }
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? mb_substr(Str::squish($value), 0, 120) : '';
    }
}
