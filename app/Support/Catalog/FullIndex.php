<?php

namespace App\Support\Catalog;

use PDO;
use RuntimeException;

/**
 * El resto de MusicBrainz: los 32 millones de canciones que no caben en el repositorio. Es
 * opcional y lo crea «php artisan catalog:full» en el propio servidor.
 *
 * Va detrás de SongIndex, que tiene las más escuchadas y las portadas comprobadas. Aquí las
 * canciones van por artista, y el disco puede no tener portada.
 */
class FullIndex
{
    /** Las de SongIndex van siempre delante. */
    private const FIRST_PLACE = 1_000_000;

    private ?PDO $db = null;

    public function __construct(private string $path) {}

    public function exists(): bool
    {
        return is_file($this->path);
    }

    /** @return list<array{title: string, artist: string, album: string, cover: string, place: int}> */
    public function search(string $query, int $limit, int $from = 0): array
    {
        $words = SongIndex::words($query);

        if ($words === [] || $limit < 1 || ! $this->exists()) {
            return [];
        }

        $this->db ??= new PDO("sqlite:$this->path", options: [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY,
        ]);

        // Cada palabra va entre comillas: nada de lo que se escriba llega como operador de búsqueda.
        $statement = $this->db->prepare('SELECT s.id, s.title, a.name AS artist, r.name AS album, hex(r.cover) AS cover
            FROM (SELECT rowid AS id FROM words WHERE words MATCH ? ORDER BY rowid LIMIT ? OFFSET ?) w
            CROSS JOIN songs s ON s.id = w.id JOIN artists a ON a.id = s.artist JOIN releases r ON r.id = s.release ORDER BY s.id');
        // La última puede estar a medias, pero todo lo que empieza por una sola letra es demasiado.
        $statement->bindValue(1, '"'.implode('" "', $words).'"'.(mb_strlen(end($words)) > 1 ? '*' : ''));
        $statement->bindValue(2, $limit, PDO::PARAM_INT);
        $statement->bindValue(3, $from, PDO::PARAM_INT);
        $statement->execute();

        return array_map(fn (array $song) => [
            'title' => $song['title'],
            'artist' => $song['artist'],
            'album' => $song['album'],
            'cover' => vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(strtolower($song['cover']), 4)),
            'place' => self::FIRST_PLACE + $song['id'],
        ], $statement->fetchAll());
    }

    /**
     * Lee canonical_musicbrainz_data.csv, que viene ordenado por artista y, casi siempre, por disco.
     *
     * @param  resource  $csv
     * @param  array<string, true>  $known  las que ya están en SongIndex, con la clave de key()
     * @param  (callable(int): void)|null  $progress
     * @param  (callable(): void)|null  $check  lanza un error si lo leído no vale: entonces se queda el buscador de antes
     */
    public function build($csv, array $known = [], ?callable $progress = null, ?callable $check = null): int
    {
        $columns = array_flip(fgetcsv($csv, escape: '') ?: []);

        foreach (['artist_credit_id', 'artist_credit_name', 'release_mbid', 'release_name', 'recording_name'] as $needed) {
            isset($columns[$needed]) || throw new RuntimeException("El volcado no trae la columna $needed");
        }
        [$creditAt, $artistAt, $coverAt, $albumAt, $titleAt] = [$columns['artist_credit_id'], $columns['artist_credit_name'], $columns['release_mbid'], $columns['release_name'], $columns['recording_name']];

        // Se escribe aparte y se cambia de golpe: quien esté buscando no nota nada.
        $temporary = "$this->path.tmp";
        @unlink($temporary);
        $db = new PDO("sqlite:$temporary", options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec('PRAGMA journal_mode = OFF; PRAGMA synchronous = OFF; PRAGMA cache_size = -65536');
        $db->exec('CREATE TABLE artists (id INTEGER PRIMARY KEY, name TEXT);
            CREATE TABLE releases (id INTEGER PRIMARY KEY, name TEXT, cover BLOB);
            CREATE TABLE songs (id INTEGER PRIMARY KEY, title TEXT, artist INTEGER, release INTEGER)');
        $db->exec("CREATE VIRTUAL TABLE words USING fts5(title, artist, content = '', tokenize = 'unicode61 remove_diacritics 2', prefix = '2 3', detail = none, columnsize = 0)");
        // Más memoria y menos escrituras: en una tarjeta SD se nota mucho.
        $db->exec("INSERT INTO words(words, rank) VALUES ('hashsize', 134217728)");
        $db->beginTransaction();
        $addArtist = $db->prepare('INSERT INTO artists VALUES (?, ?)');
        $addRelease = $db->prepare('INSERT INTO releases VALUES (?, ?, ?)');
        $addSong = $db->prepare('INSERT INTO songs VALUES (?, ?, ?, ?)');
        $addWords = $db->prepare('INSERT INTO words (rowid, title, artist) VALUES (?, ?, ?)');
        $count = $artist = $release = 0;
        $credit = $cover = null;

        while (($row = fgetcsv($csv, escape: '')) !== false) {
            [$title, $name] = [$row[$titleAt] ?? '', $row[$artistAt] ?? ''];

            if ($title === '' || $name === '' || isset($known[self::key($title, $name)])) {
                continue;
            }
            if ($row[$creditAt] !== $credit) {
                $credit = $row[$creditAt];
                $addArtist->execute([++$artist, $name]);
            }
            if ($row[$coverAt] !== $cover) {
                $cover = $row[$coverAt];
                $addRelease->bindValue(1, ++$release, PDO::PARAM_INT);
                $addRelease->bindValue(2, $row[$albumAt]);
                $addRelease->bindValue(3, hex2bin(str_replace('-', '', $cover)), PDO::PARAM_LOB);
                $addRelease->execute();
            }
            $addSong->execute([++$count, $title, $artist, $release]);
            $addWords->execute([$count, $title, $name]);

            if ($progress && $count % 500_000 === 0) {
                $progress($count);
            }
        }

        $db->commit();
        $check && $check();
        $count > 0 || throw new RuntimeException('El volcado está vacío');
        $db->exec("INSERT INTO words(words) VALUES ('optimize')");
        $db = $addArtist = $addRelease = $addSong = $addWords = null;
        rename($temporary, $this->path);
        $this->db = null;

        return $count;
    }

    public static function key(string $title, string $artist): string
    {
        return hash('xxh64', mb_strtolower("$title|$artist"), true);
    }
}
