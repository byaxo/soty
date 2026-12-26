<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Búsqueda de canciones y portadas en Deezer. Todo pasa por aquí: el navegador nunca
 * habla con Deezer, y a Deezer solo le llega lo buscado, sin datos de quién busca.
 */
class Catalog
{
    public const COVER = '/^[0-9a-f]{32}$/';

    public const COVER_SIZES = [250, 500, 1000];

    /** Versiones que casi nunca son la que se busca, salvo que se pidan. */
    private const VERSIONS = '/remix|live|vivo|directo|karaoke|instrumental|acoustic|acústic|sped|slowed|cover|tribut/iu';

    private const RESULTS = 8;

    private const MAX_COVER_BYTES = 2_000_000;

    /**
     * @return list<array{title: string, artist: string, album: string, cover: ?string}>|null null si el catálogo no responde
     */
    public function search(string $query): ?array
    {
        $key = 'catalog:'.hash('sha256', Str::lower(Str::squish($query)));

        if (is_array($cached = Cache::get($key))) {
            return $cached;
        }

        // Deezer admite 50 peticiones cada 5 segundos para toda la web.
        if (! RateLimiter::attempt('deezer', 40, fn () => true, 5)) {
            return null;
        }

        try {
            $tracks = Http::timeout(4)->connectTimeout(2)->acceptJson()
                ->get('https://api.deezer.com/search', ['q' => $query, 'limit' => 25])->json('data');
        } catch (ConnectionException) {
            return null;
        }

        // Si se agota el cupo, Deezer responde 200 con un "error" y sin "data".
        if (! is_array($tracks)) {
            return null;
        }

        $songs = collect($tracks)
            ->map(fn ($track) => [
                'title' => $this->text(data_get($track, 'title')),
                'artist' => $this->text(data_get($track, 'artist.name')),
                'album' => $this->text(data_get($track, 'album.title')),
                'cover' => $this->cover(data_get($track, 'album.md5_image') ?: data_get($track, 'md5_image')),
            ])
            ->filter(fn (array $song) => $song['title'] !== '' && $song['artist'] !== '')
            ->unique(fn (array $song) => Str::lower($song['title'].'|'.$song['artist']))
            ->when(! preg_match(self::VERSIONS, $query), fn ($songs) => $songs->sortBy(fn (array $song) => preg_match(self::VERSIONS, $song['title'])))
            ->take(self::RESULTS)->values()->all();

        Cache::put($key, $songs, now()->addDay());

        return $songs;
    }

    /**
     * Descarga una portada sin guardarla. La dirección la construimos aquí a partir de un
     * identificador validado: nadie puede hacer que el servidor visite otra web.
     */
    public function coverImage(string $cover, int $size): ?string
    {
        if (! preg_match(self::COVER, $cover) || ! in_array($size, self::COVER_SIZES, true)) {
            return null;
        }

        try {
            $response = Http::timeout(6)->connectTimeout(2)->withoutRedirecting()
                ->get("https://cdn-images.dzcdn.net/images/cover/$cover/{$size}x$size-000000-80-0-0.jpg");
        } catch (ConnectionException) {
            return null;
        }

        $image = $response->ok() ? $response->body() : '';

        return str_starts_with($image, "\xFF\xD8\xFF") && strlen($image) <= self::MAX_COVER_BYTES ? $image : null;
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? mb_substr(Str::squish($value), 0, 120) : '';
    }

    private function cover(mixed $value): ?string
    {
        return is_string($value) && preg_match(self::COVER, $value) ? $value : null;
    }
}
