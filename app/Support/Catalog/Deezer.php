<?php

namespace App\Support\Catalog;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

/** No pide claves. La portada se identifica con los 32 caracteres que le da Deezer. */
class Deezer implements Source
{
    public function name(): string
    {
        return 'Deezer';
    }

    public function tracks(string $query): ?array
    {
        // Deezer admite 50 peticiones cada 5 segundos para toda la web.
        if (! RateLimiter::attempt('deezer', 40, fn () => true, 5)) {
            return null;
        }

        $tracks = Http::timeout(4)->connectTimeout(2)->acceptJson()
            ->get('https://api.deezer.com/search', ['q' => $query, 'limit' => 25])->json('data');

        // Si se agota el cupo, Deezer responde 200 con un "error" y sin "data".
        return is_array($tracks) ? array_map(fn ($track) => [
            'title' => data_get($track, 'title'),
            'artist' => data_get($track, 'artist.name'),
            'album' => data_get($track, 'album.title'),
            'cover' => data_get($track, 'album.md5_image') ?: data_get($track, 'md5_image'),
        ], array_values($tracks)) : null;
    }

    public function owns(string $cover): bool
    {
        return (bool) preg_match('/^[0-9a-f]{32}$/D', $cover);
    }

    public function imageUrl(string $cover, int $size): string
    {
        return "https://cdn-images.dzcdn.net/images/cover/$cover/{$size}x$size-000000-80-0-0.jpg";
    }
}
