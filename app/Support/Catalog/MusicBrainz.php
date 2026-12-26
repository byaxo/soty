<?php

namespace App\Support\Catalog;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;

/**
 * El catálogo abierto: canciones de MusicBrainz y portadas del Cover Art Archive. No pide
 * claves, no tiene tope de usuarios y no cuesta dinero.
 *
 * Primero se busca dentro (SongIndex). Si ahí hay poco, porque la canción es nueva, poco
 * conocida o está mal escrita, se pregunta a ListenBrainz. Y si alguien quiere mirar en las
 * decenas de millones que hay, a MusicBrainz. La portada se identifica con el disco.
 */
class MusicBrainz implements Source
{
    private const RELEASE = '/^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/D';

    /** Con menos resultados propios que estos, se pregunta también fuera. */
    private const ENOUGH = 4;

    /** Los que se ven sin pedir más. */
    private const SEEN = 12;

    public function __construct(private SongIndex $index, private FullIndex $full) {}

    public function name(): string
    {
        return 'MusicBrainz';
    }

    public function url(): string
    {
        return 'https://musicbrainz.org';
    }

    public function isOpen(): bool
    {
        return true;
    }

    public function tracks(string $query, bool $deep = false): ?array
    {
        $songs = $this->local($query, Catalog::SORTED);

        if (! $deep && count($songs) >= self::ENOUGH) {
            return $songs;
        }

        $key = ($deep ? 'musicbrainz:' : 'listenbrainz:').hash('sha256', $query);

        try {
            $online = Cache::get($key) ?? ($deep ? $this->everything($query) : null) ?? $this->online($query);
        } catch (ConnectionException) {
            // Sin conexión queda lo que tengamos aquí.
            $online = null;
        }

        if ($online !== null) {
            Cache::put($key, $online, now()->addDay());
        }

        // Lo que ya se veía se queda arriba y en su sitio.
        return $online === null && $songs === [] ? null : [...array_slice($songs, 0, self::SEEN), ...$online ?? [], ...array_slice($songs, self::SEEN)];
    }

    public function local(string $query, int $limit, int $from = 0): array
    {
        $songs = $this->index->search($query, $limit, $from);

        // Cuando se acaban las más escuchadas, siguen las demás, si se han importado.
        if (count($songs) < $limit && $this->full->exists()) {
            $before = $songs === [] && $from > 0 ? $this->index->count($query) : $from + count($songs);
            array_push($songs, ...$this->full->search($query, $limit - count($songs), $from + count($songs) - $before));
        }

        return $this->sort($songs, $query);
    }

    public function popular(): array
    {
        // Una latina y una de fuera, alternando.
        [$latin, $global] = [$this->index->hits(true, 12), $this->index->hits(false, 24)];

        return collect($global)->flatMap(fn (array $song, int $i) => array_filter([$latin[$i] ?? null, $song]))->values()->all();
    }

    /**
     * Las más escuchadas primero, pero con ventaja para las que se llaman justo como lo buscado.
     *
     * @param  list<array<string, mixed>>  $songs
     */
    private function sort(array $songs, string $query): array
    {
        $plain = fn (string $text) => implode(' ', SongIndex::words(Str::ascii($text)));
        $wanted = $plain($query);

        return collect($songs)->sortBy(function (array $song) use ($plain, $wanted) {
            [$title, $artist] = [$plain($song['title']), $plain($song['artist'])];

            return $song['place'] / match (true) {
                $title === $wanted, "$title $artist" === $wanted, "$artist $title" === $wanted, str_starts_with("$artist ", "$wanted ") => 30,
                str_starts_with($title, $wanted), str_starts_with($artist, $wanted) => 4,
                default => 1,
            };
        })->values()->all();
    }

    /** @return list<array{title: mixed, artist: mixed, album: mixed, cover: mixed}>|null */
    private function online(string $query): ?array
    {
        // ListenBrainz admite 30 consultas cada 10 segundos, y cada búsqueda hace tres.
        if (! RateLimiter::attempt('listenbrainz', 8, fn () => true, 10)) {
            return null;
        }

        $found = $this->http()->get('https://labs.api.listenbrainz.org/recording-search/json', ['query' => $query])->json();
        $found = collect(is_array($found) && array_is_list($found) ? $found : [])
            ->filter(fn ($song) => is_string($id = data_get($song, 'recording_mbid')) && preg_match(self::RELEASE, $id))
            ->keyBy('recording_mbid')->take(10);

        if ($found->isEmpty()) {
            return [];
        }

        return $this->describe($found);
    }

    /**
     * Busca en todo MusicBrainz. Tarda unos segundos.
     *
     * @return list<array{title: mixed, artist: mixed, album: mixed, cover: mixed}>|null
     */
    private function everything(string $query): ?array
    {
        // MusicBrainz admite una consulta por segundo. A ratos está ocupado y conviene insistir.
        for ($attempt = 0; $attempt < 3; $attempt++) {
            if (RateLimiter::attempt('musicbrainz', 1, fn () => true, 1)) {
                $response = rescue(fn () => $this->http()->get('https://musicbrainz.org/ws/2/recording', ['query' => $query, 'dismax' => 'true', 'fmt' => 'json', 'limit' => 100]), report: false);

                if ($response?->ok()) {
                    break;
                }
            }
            Sleep::for(1)->second();
        }

        if (! ($response ?? null)?->ok()) {
            return null;
        }

        $wanted = SongIndex::words(Str::ascii($query));
        $found = collect((array) $response->json('recordings'))
            ->filter(fn ($song) => is_string($id = data_get($song, 'id')) && preg_match(self::RELEASE, $id))
            ->map(fn ($song) => [
                'recording_mbid' => $song['id'],
                'recording_name' => data_get($song, 'title'),
                'artist_credit_name' => collect((array) data_get($song, 'artist-credit'))->map(fn ($artist) => data_get($artist, 'name').data_get($artist, 'joinphrase'))->implode(''),
                'release_name' => data_get($song, 'releases.0.title'),
            ])
            // Primero las que tienen todo lo buscado: MusicBrainz también trae las que tienen algo.
            ->sortByDesc(fn (array $song) => count(array_intersect($wanted, SongIndex::words(Str::ascii($song['recording_name'].' '.$song['artist_credit_name'])))))
            ->keyBy('recording_mbid');
        $all = $found->filter(fn (array $song) => array_diff($wanted, SongIndex::words(Str::ascii($song['recording_name'].' '.$song['artist_credit_name']))) === []);

        return $found->isEmpty() ? [] : $this->describe($all->isEmpty() ? $found->take(24) : $all);
    }

    /**
     * Ordena por oyentes y busca qué disco tiene portada.
     *
     * @param  Collection<string, array<string, mixed>>  $found
     * @return list<array{title: mixed, artist: mixed, album: mixed, cover: mixed}>
     */
    private function describe(Collection $found): array
    {
        $ids = $found->keys()->all();
        $details = $this->http()->get('https://api.listenbrainz.org/1/metadata/recording/', ['recording_mbids' => implode(',', $ids), 'inc' => 'release'])->json();
        $listens = collect($this->http()->post('https://api.listenbrainz.org/1/popularity/recording', ['recording_mbids' => $ids])->json())
            ->mapWithKeys(fn ($row) => [(string) data_get($row, 'recording_mbid') => (int) data_get($row, 'total_user_count')]);

        $cover = fn (string $id) => data_get($details, "$id.release.caa_id") ? data_get($details, "$id.release.caa_release_mbid") : null;

        // Entre dos parecidas, mejor la que tiene portada.
        return $found->sortByDesc(fn ($song, string $id) => (1 + ($listens[$id] ?? 0)) * ($cover($id) ? 20 : 1))->map(fn ($song, string $id) => [
            'title' => data_get($song, 'recording_name'),
            'artist' => data_get($song, 'artist_credit_name'),
            'album' => data_get($song, 'release_name'),
            'cover' => $cover($id),
        ])->values()->all();
    }

    private function http(): PendingRequest
    {
        return Http::timeout(5)->connectTimeout(2)->acceptJson()->withUserAgent(config('soty.agent'));
    }

    public function owns(string $cover): bool
    {
        return (bool) preg_match(self::RELEASE, $cover);
    }

    public function imageUrl(string $cover, int $size): string
    {
        return "https://coverartarchive.org/release/$cover/front-".($size === 1000 ? 1200 : $size);
    }

    /** El archivo reparte las imágenes entre los servidores de Internet Archive. */
    public function serves(string $host): bool
    {
        return $host === 'coverartarchive.org' || $host === 'archive.org' || str_ends_with($host, '.archive.org');
    }
}
