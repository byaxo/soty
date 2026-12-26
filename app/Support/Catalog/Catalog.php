<?php

namespace App\Support\Catalog;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Lottery;
use Illuminate\Support\Str;
use Throwable;

/**
 * Búsqueda de canciones y portadas. Todo pasa por aquí: el navegador nunca habla con el
 * catálogo, y si hay que preguntar fuera solo sale lo buscado, sin datos de quién busca.
 *
 * Se usa un único catálogo cada vez: Spotify no permite mezclar su contenido con otros.
 */
class Catalog
{
    /** Identificador de una portada propia, de MusicBrainz (con guiones), de Spotify (22) o de Deezer (32). */
    public const COVER = '/^(?:propia-[0-9a-z]{26}|[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}|[0-9A-Za-z]{22}|[0-9a-f]{32})$/D';

    public const COVER_SIZES = [250, 500, 1000];

    /** Versiones que casi nunca son la que se busca, salvo que se pidan. */
    private const VERSIONS = '/remix|live|vivo|directo|karaoke|instrumental|acoustic|acústic|sped|slowed|cover|tribut/iu';

    private const RESULTS = 12;

    /** Cuántas añade cada «Ver más». */
    private const PAGE = 48;

    /** De las propias, las que se ordenan por parecido con lo buscado. El resto va por oyentes. */
    public const SORTED = 400;

    private const DEEP_RESULTS = 48;

    private const POPULAR = 24;

    private const MAX_COVER_BYTES = 2_000_000;

    /** Lo que pueden ocupar las portadas guardadas: unas 15.000. */
    private const MAX_STORED_BYTES = 1_000_000_000;

    public function __construct(private Source $source) {}

    public function source(): Source
    {
        return $this->source;
    }

    /**
     * @return list<array{title: string, artist: string, album: string, cover: ?string}>|null null si el catálogo no responde
     */
    public function search(string $query, bool $deep = false): ?array
    {
        return $this->remember(
            $this->source->isOpen() ? null : hash('sha256', Str::lower(Str::squish($query))),
            fn () => $this->source->tracks(Str::lower(Str::squish($query)), $deep),
            fn (Collection $songs) => $this->originalsFirst($songs, $query)->take($deep ? self::DEEP_RESULTS : self::RESULTS),
        );
    }

    /**
     * Las siguientes del catálogo propio: así se puede recorrer entera la discografía de alguien.
     *
     * @param  int  $page  la 0 es la de search()
     * @return list<array{title: string, artist: string, album: string, cover: ?string}>
     */
    public function more(string $query, int $page): array
    {
        $query = Str::lower(Str::squish($query));
        $total = 0;

        $songs = $this->remember(null, fn () => $this->source->local($query, self::SORTED), function (Collection $songs) use ($query, $page, &$total) {
            $total = $songs->count();

            return $this->originalsFirst($songs, $query)->slice(self::RESULTS + ($page - 1) * self::PAGE, self::PAGE);
        });

        if ($songs !== [] || $total === 0) {
            return $songs;
        }
        $later = $page - 1 - (int) ceil(max(0, $total - self::RESULTS) / self::PAGE);

        return $this->remember(null, fn () => $this->source->local($query, self::PAGE, self::SORTED + $later * self::PAGE), fn (Collection $songs) => $songs);
    }

    /** Los remixes, directos y versiones van detrás, salvo que se busquen. */
    private function originalsFirst(Collection $songs, string $query): Collection
    {
        return preg_match(self::VERSIONS, $query) ? $songs : $songs->sortBy(fn (array $song) => preg_match(self::VERSIONS, $song['title']));
    }

    /**
     * Éxitos para empezar, para elegir tocando portadas. Aquí todas necesitan la suya.
     *
     * @return list<array{title: string, artist: string, album: string, cover: string}>|null
     */
    public function popular(): ?array
    {
        return $this->remember($this->source->isOpen() ? null : 'popular', $this->source->popular(...), fn (Collection $songs) => $songs->whereNotNull('cover')->take(self::POPULAR));
    }

    /**
     * Pide canciones al servicio, las limpia y, si hay clave, las guarda un día. Los fallos no se guardan.
     *
     * @param  Closure(): ?array  $fetch
     * @param  Closure(Collection): Collection  $choose
     */
    private function remember(?string $key, Closure $fetch, Closure $choose): ?array
    {
        $key = $key === null ? null : 'catalog:'.$this->source->name().':'.$key;

        if ($key !== null && is_array($cached = Cache::get($key))) {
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

        if ($key !== null) {
            Cache::put($key, $songs, now()->addDay());
        }
        $this->sweep();

        return $songs;
    }

    /**
     * Una portada. La dirección sale de un identificador validado y de servidores conocidos:
     * nadie puede hacer que el nuestro visite otra web. Solo se guardan las del catálogo abierto.
     */
    public function coverImage(string $cover, int $size): ?string
    {
        if (! $this->source->owns($cover) || ! in_array($size, self::COVER_SIZES, true)) {
            return null;
        }

        $file = $this->source->isOpen() ? config('soty.covers').'/'.substr($cover, 0, 2)."/$cover-$size.jpg" : null;

        if ($file !== null && is_file($file) && filesize($file) > 0) {
            return file_get_contents($file);
        }

        // Los discos sin portada se apuntan en la caché, que caduca. En el disco, cualquiera
        // podría llenarlo de ficheros vacíos pidiendo portadas inventadas.
        $missing = "cover:none:$cover:$size";

        if ($file !== null && Cache::has($missing)) {
            return null;
        }

        try {
            $url = $this->source->imageUrl($cover, $size);
            $image = $url === null ? null : $this->download($url);
        } catch (ConnectionException) {
            return null;
        }

        if ($file !== null && $image === '') {
            Cache::put($missing, true, now()->addHour());
            // Las versiones anteriores sí dejaban ese fichero vacío.
            File::delete($file);
            $this->sweep();
        } elseif ($file !== null && $image !== null) {
            $this->store($file, $image);
        }

        return $image ?: null;
    }

    /** Sigue los saltos uno a uno, y solo por HTTPS y dentro de los servidores del catálogo. Vacío si no existe. */
    private function download(string $url): ?string
    {
        for ($hops = 0; $hops < 4; $hops++) {
            $parts = parse_url($url);

            if (($parts['scheme'] ?? '') !== 'https' || isset($parts['port']) || ! $this->source->serves($parts['host'] ?? '')) {
                return null;
            }

            $response = Http::timeout(8)->connectTimeout(3)->withoutRedirecting()->withUserAgent(config('soty.agent'))
                ->retry(2, 300, fn (?Throwable $error) => $error instanceof ConnectionException, throw: false)->get($url);

            if (! $response->redirect()) {
                if ($response->notFound()) {
                    return '';
                }
                $image = $response->ok() ? $response->body() : '';

                return str_starts_with($image, "\xFF\xD8\xFF") && strlen($image) <= self::MAX_COVER_BYTES ? $image : null;
            }

            $url = $response->header('Location');
        }

        return null;
    }

    private function store(string $file, string $image): void
    {
        File::ensureDirectoryExists(dirname($file));
        File::replace($file, $image);

        // De vez en cuando se tiran las más antiguas, para no llenar el disco.
        Lottery::odds(1, 200)->winner(function () {
            $files = collect(File::allFiles(config('soty.covers')))->sortByDesc->getMTime();
            $used = 0;

            foreach ($files as $stored) {
                if (($used += $stored->getSize()) > self::MAX_STORED_BYTES) {
                    File::delete($stored->getPathname());
                }
            }
        })->choose();
    }

    /** Las búsquedas y las portadas son públicas: de vez en cuando se borran las caducadas para que la tabla no crezca sin fin. */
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
