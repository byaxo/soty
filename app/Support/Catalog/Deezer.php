<?php

namespace App\Support\Catalog;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

/** No pide claves. La portada se identifica con los 32 caracteres que le da Deezer. */
class Deezer implements Source
{
    /** «Fuego Latino» y «20s Hits», que mantiene Deezer. Su lista de lo más escuchado se llena de villancicos en diciembre. */
    private const HITS = [178699142, 13650084141];

    public function name(): string
    {
        return 'Deezer';
    }

    public function url(): string
    {
        return 'https://www.deezer.com';
    }

    public function isOpen(): bool
    {
        return false;
    }

    public function serves(string $host): bool
    {
        return $host === 'cdn-images.dzcdn.net';
    }

    public function tracks(string $query, bool $deep = false): ?array
    {
        return $this->get('search', ['q' => $query, 'limit' => 25]);
    }

    public function local(string $query, int $limit, int $from = 0): array
    {
        return [];
    }

    public function popular(): ?array
    {
        $lists = array_filter(array_map(fn (int $id) => $this->get("playlist/$id/tracks", ['limit' => 20]), self::HITS));

        // Una de cada, alternando.
        return $lists === [] ? null : collect($lists)->flatMap(fn (array $list, int $i) => collect($list)
            ->map(fn (array $track, int $place) => ['order' => $place * 10 + $i, ...$track]))
            ->sortBy('order')->values()->all();
    }

    /**
     * @param  array<string, mixed>  $query
     * @return list<array{title: mixed, artist: mixed, album: mixed, cover: mixed}>|null
     */
    private function get(string $path, array $query): ?array
    {
        // Deezer admite 50 peticiones cada 5 segundos para toda la web.
        if (! RateLimiter::attempt('deezer', 40, fn () => true, 5)) {
            return null;
        }

        $tracks = Http::timeout(4)->connectTimeout(2)->acceptJson()
            ->get("https://api.deezer.com/$path", $query)->json('data');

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
