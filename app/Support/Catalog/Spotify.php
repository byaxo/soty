<?php

namespace App\Support\Catalog;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Catálogo de Spotify con las claves de la web ("client credentials"): nadie tiene que
 * vincular su cuenta y Spotify no sabe quién busca. La portada se identifica con la
 * canción, porque Spotify pide enlazarla y no guardar sus imágenes ni sus direcciones.
 */
class Spotify implements Source
{
    private const TRACK = '/^[0-9A-Za-z]{22}$/D';

    private const IMAGE = '~^https://(?:i\.scdn\.co|image-cdn-[a-z]{2}\.spotifycdn\.com)/image/[0-9A-Za-z]+$~D';

    public function __construct(private string $id, private string $secret, private string $market) {}

    public static function link(?string $cover): ?string
    {
        return $cover !== null && preg_match(self::TRACK, $cover) ? "https://open.spotify.com/track/$cover" : null;
    }

    public function name(): string
    {
        return 'Spotify';
    }

    public function url(): string
    {
        return 'https://www.spotify.com';
    }

    public function isOpen(): bool
    {
        return false;
    }

    public function serves(string $host): bool
    {
        return $host === 'i.scdn.co' || preg_match('/^image-cdn-[a-z]{2}\.spotifycdn\.com$/D', $host);
    }

    public function tracks(string $query, bool $deep = false): ?array
    {
        // 10 es el máximo que admite Spotify por búsqueda.
        $tracks = $this->get('search', ['q' => $query, 'type' => 'track', 'limit' => 10])?->json('tracks.items');

        return is_array($tracks) ? array_map(function ($track) {
            $this->remember($track);

            return [
                'title' => data_get($track, 'name'),
                'artist' => implode(', ', array_filter((array) data_get($track, 'artists.*.name'), is_string(...))),
                'album' => data_get($track, 'album.name'),
                'cover' => data_get($track, 'id'),
            ];
        }, array_values(array_filter($tracks))) : null;
    }

    public function local(string $query, int $limit, int $from = 0): array
    {
        return [];
    }

    public function popular(): array
    {
        // Spotify no deja leer sus listas de éxitos con las claves de la web.
        return [];
    }

    public function owns(string $cover): bool
    {
        return (bool) preg_match(self::TRACK, $cover);
    }

    public function imageUrl(string $cover, int $size): ?string
    {
        $images = Cache::get("spotify:images:$cover") ?? $this->remember($this->get("tracks/$cover")?->json()) ?? [];
        ksort($images);

        // La más pequeña que llegue al tamaño pedido o, si ninguna llega, la mayor.
        foreach ($images as $width => $url) {
            if ($width >= $size) {
                return $url;
            }
        }

        return $images === [] ? null : end($images);
    }

    /**
     * Las direcciones de la portada se recuerdan un día, para no repetir la consulta.
     *
     * @return array<int, string>|null
     */
    private function remember(mixed $track): ?array
    {
        $id = data_get($track, 'id');

        if (! is_string($id) || ! $this->owns($id)) {
            return null;
        }

        $images = collect((array) data_get($track, 'album.images'))
            ->filter(fn ($image) => is_string($url = data_get($image, 'url')) && preg_match(self::IMAGE, $url))
            ->mapWithKeys(fn ($image) => [(int) data_get($image, 'width') => $image['url']])->all();

        Cache::put("spotify:images:$id", $images, now()->addDay());

        return $images;
    }

    /** @param array<string, mixed> $query */
    private function get(string $path, array $query = []): ?Response
    {
        if (Cache::has('spotify:pause') || ! $token = $this->token()) {
            return null;
        }

        $response = Http::timeout(4)->connectTimeout(2)->acceptJson()->withToken($token)
            ->get("https://api.spotify.com/v1/$path", [...$query, 'market' => $this->market]);

        if ($response->ok()) {
            return $response;
        }

        match ($response->status()) {
            // Cupo agotado: insistir solo lo alarga.
            429 => $this->pause($response, $response->json('error.reason') === 'QUOTA_EXCEEDED' || $response->json('reason') === 'QUOTA_EXCEEDED'
                ? 3600 : min(3600, max(1, (int) $response->header('Retry-After')))),
            401 => Cache::forget('spotify:token'),
            403 => $this->pause($response, 60),
            default => null,
        };

        return null;
    }

    private function token(): ?string
    {
        if ($token = Cache::get('spotify:token')) {
            return Crypt::decryptString($token);
        }

        $response = Http::timeout(4)->connectTimeout(2)->acceptJson()->asForm()->withBasicAuth($this->id, $this->secret)
            ->post('https://accounts.spotify.com/api/token', ['grant_type' => 'client_credentials']);
        $token = $response->json('access_token');

        if (! $response->ok() || ! is_string($token)) {
            $this->pause($response, 60);

            return null;
        }

        Cache::put('spotify:token', Crypt::encryptString($token), max(1, (int) $response->json('expires_in') - 120));

        return $token;
    }

    private function pause(Response $response, int $seconds): void
    {
        Cache::put('spotify:pause', true, $seconds);
        Log::warning('Spotify ha rechazado una petición. Revisa las claves, el cupo y que la cuenta de la app tenga Premium.', [
            'estado' => $response->status(),
            'pausa' => $seconds,
        ]);
    }
}
