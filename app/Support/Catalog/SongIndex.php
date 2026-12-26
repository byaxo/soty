<?php

namespace App\Support\Catalog;

use PDO;
use RuntimeException;

/**
 * El catálogo que soty lleva dentro: un fichero SQLite de solo lectura con las canciones más
 * escuchadas de MusicBrainz. Buscar en él es instantáneo y no sale de este servidor.
 *
 * Lo crea «php artisan catalog:build» a partir de database/catalog/songs.tsv.gz.
 */
class SongIndex
{
    private ?PDO $db = null;

    public function __construct(private string $path) {}

    public function exists(): bool
    {
        return is_file($this->path);
    }

    /**
     * Las más escuchadas que contienen todas las palabras. La última puede estar a medias.
     *
     * @return list<array{title: string, artist: string, album: string, cover: ?string, place: int}>
     */
    public function search(string $query, int $limit, int $from = 0): array
    {
        $words = self::words($query);

        if ($words === [] || ! $this->exists()) {
            return [];
        }

        // Cada palabra va entre comillas: nada de lo que se escriba llega como operador de búsqueda.
        $match = '"'.implode('" "', $words).'"*';

        // La fila es el puesto por oyentes, así que este orden no obliga a leer todas las coincidencias.
        return $this->rows('SELECT rowid AS place, title, artist, album, cover FROM songs WHERE songs MATCH ? ORDER BY rowid LIMIT ? OFFSET ?', [$match, $limit, $from]);
    }

    /** @return array<string, true> las que hay, para no repetirlas en FullIndex */
    public function keys(): array
    {
        $keys = [];

        for ($from = 0; $this->exists() && $songs = $this->rows('SELECT rowid AS place, title, artist FROM songs WHERE rowid > ? ORDER BY rowid LIMIT 20000', [$from]); $from = end($songs)['place']) {
            foreach ($songs as $song) {
                $keys[FullIndex::key($song['title'], $song['artist'])] = true;
            }
        }

        return $keys;
    }

    public function count(string $query): int
    {
        $words = self::words($query);

        return $words === [] || ! $this->exists() ? 0 : $this->rows('SELECT count(*) AS n FROM songs WHERE songs MATCH ?', ['"'.implode('" "', $words).'"*'])[0]['n'];
    }

    /**
     * Lo más escuchado de lo publicado en el último año del catálogo, con portada y una por artista.
     *
     * @return list<array{title: string, artist: string, album: string, cover: string}>
     */
    public function hits(bool $latin, int $limit): array
    {
        return ! $this->exists() ? [] : $this->rows('SELECT title, artist, album, cover FROM hits WHERE latin = ? ORDER BY rank LIMIT ?', [(int) $latin, $limit]);
    }

    /** @return list<string> */
    public static function words(string $text): array
    {
        return array_slice(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 12);
    }

    /** @return int cuántas canciones hay */
    public function build(string $source): int
    {
        $lines = gzopen($source, 'rb') ?: throw new RuntimeException("No se puede leer $source");
        $songs = [];

        while (($line = gzgets($lines)) !== false) {
            $songs[] = explode("\t", rtrim($line, "\n"));
        }
        gzclose($lines);

        usort($songs, fn (array $a, array $b) => (int) $b[6] <=> (int) $a[6]);
        $latest = max(array_map(fn (array $song) => min((int) $song[4], (int) date('Y')), $songs) ?: [0]);

        // Se escribe aparte y se cambia de golpe: quien esté buscando no nota nada.
        $temporary = "$this->path.tmp";
        @unlink($temporary);
        $db = new PDO("sqlite:$temporary");
        $db->exec('PRAGMA journal_mode = OFF; PRAGMA synchronous = OFF');
        $db->exec("CREATE VIRTUAL TABLE songs USING fts5(title, artist, album, cover UNINDEXED, tokenize = 'unicode61 remove_diacritics 2', prefix = '1 2 3', detail = none, columnsize = 0)");
        $db->exec('CREATE TABLE hits (rank INTEGER PRIMARY KEY, latin INTEGER, title TEXT, artist TEXT, album TEXT, cover TEXT)');
        $db->beginTransaction();
        $song = $db->prepare('INSERT INTO songs (rowid, title, artist, album, cover) VALUES (?, ?, ?, ?, ?)');
        $hit = $db->prepare('INSERT INTO hits VALUES (?, ?, ?, ?, ?, ?)');
        $seen = [];

        foreach ($songs as $i => [$title, $artist, $album, $cover, $year, $latin]) {
            $song->execute([$i + 1, $title, $artist, $album, $cover ?: null]);
            $main = self::words($artist)[0] ?? $artist;

            if ($cover !== '' && (int) $year === $latest && count($seen) < 200 && ! isset($seen[$main])) {
                $seen[$main] = true;
                $hit->execute([$i + 1, (int) $latin, $title, $artist, $album, $cover]);
            }
        }

        $db->commit();
        $db->exec("INSERT INTO songs(songs) VALUES ('optimize')");
        $db = $song = $hit = null;
        rename($temporary, $this->path);
        $this->db = null;

        return count($songs);
    }

    /** @param list<string|int> $values */
    private function rows(string $sql, array $values): array
    {
        $this->db ??= new PDO("sqlite:$this->path", options: [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY,
        ]);
        $statement = $this->db->prepare($sql);

        foreach ($values as $i => $value) {
            $statement->bindValue($i + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->execute();

        return $statement->fetchAll();
    }
}
