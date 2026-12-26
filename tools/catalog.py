#!/usr/bin/env python3
"""Genera database/catalog/songs.tsv.gz, el catálogo de canciones que lleva soty dentro.

Fuentes abiertas, sin claves ni cuentas:
  - MusicBrainz, "canonical data" (CC0): título, artista, disco e identificadores.
  - ListenBrainz: cuánta gente escucha cada canción, su año y qué disco tiene portada.

Uso:  pip install duckdb zstandard
      python3 tools/catalog.py CARPETA_DE_TRABAJO [volcado.tar.zst]

El volcado (unos 2 GB) está en https://data.metabrainz.org/pub/musicbrainz/canonical_data/
Tarda alrededor de una hora, casi toda en consultas a ListenBrainz dentro de su cupo. Se puede
cortar y repetir: sigue por donde iba. Al terminar: php artisan catalog:build
"""
import gzip
import io
import json
import re
import sys
import tarfile
import threading
import time
import urllib.error
import urllib.parse
import urllib.request
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path

import duckdb
import zstandard

API = 'https://api.listenbrainz.org/1/'
OUT = Path(__file__).resolve().parent.parent / 'database/catalog/songs.tsv.gz'
MAX_SONGS = 220_000    # Las más escuchadas de todo el catálogo...
BEST_OF = 4            # ...y las mejores de cada artista, aunque no lleguen: así entran los de aquí.
BEST_OF_SPANISH = 15   # De quien canta en español, más: es lo que más se buscará aquí.
WORKERS = 3

# De estos, la discografía entera: también remixes, directos, colaboraciones y rarezas. Lo que el
# volcado aún no traiga se pide a MusicBrainz.
FAVOURITES = [
    'Skrillex', 'ISOxo', 'Knock2', 'ISOKNOCK', 'The Prodigy', 'Queens of the Stone Age', 'Kanye West',
    'Jack Ü', 'Dog Blood', '¥$', 'KIDS SEE GHOSTS',
]

# Para que la rejilla de éxitos no sea solo música en inglés.
LATIN = {
    'Spain', 'Mexico', 'Argentina', 'Colombia', 'Puerto Rico', 'Chile', 'Peru', 'Venezuela', 'Cuba',
    'Dominican Republic', 'Uruguay', 'Ecuador', 'Bolivia', 'Paraguay', 'Panama', 'Costa Rica',
    'Guatemala', 'Honduras', 'El Salvador', 'Nicaragua',
}

# Mirar los 32 millones de canciones serían demasiadas consultas para un servicio que se mantiene
# con donaciones. Bastan los artistas con muchas escuchas por canción y los de discografía corta.
WORTH_IT = "a.listens >= 5000 AND (a.listens >= 5000 * a.songs OR (a.songs <= 120 AND a.listens >= 300 * a.songs))"
# Quien canta en español tiene menos escuchas en ListenBrainz de las que le tocarían: se le pide
# menos. Se reconoce por las palabras de sus títulos.
WORTH_IT += " OR (a.spanish AND a.listens >= 5000 AND a.songs <= 1000 AND a.listens >= 100 * a.songs)"
SPANISH = r"(?i)\b(que|el|la|los|las|mi|tu|te|con|una|por|no|en|y|de|del)\b"
OTHERS = r"(?i)\b(the|of|and|you|my|le|les|du|et|é|não|da|do|um|der|die|und|il|di|che)\b"
# Los nombres también cuentan cuando firman con más gente. «Ye» es Kanye West, y hay que afinar más.
CREDITED = '(?i:(^|[^\\p{L}\\p{N}])(' + '|'.join(map(re.escape, FAVOURITES)) + r')($|[^\p{L}\p{N}]))|(^|, |& |feat\. |[x×] )Ye($|,| &| feat)'
VERSIONS = r"(?i)[(\[-].*\b(live|remix|mix|karaoke|instrumental|acoustic|demo|version|edit|take|session|rehearsal|outtake|directo|vivo|commentary|interview)\b"

resume_at = 0.0
gate = threading.Lock()


def ask(path, body):
    """Una consulta, esperando cuando ListenBrainz dice que se acaba el cupo."""
    global resume_at
    for attempt in range(12):
        time.sleep(max(0.0, resume_at - time.time()))
        try:
            request = urllib.request.Request(API + path, json.dumps(body).encode(), {'Content-Type': 'application/json', 'User-Agent': 'soty-catalog/1.0'})
            with urllib.request.urlopen(request, timeout=90) as response:
                data = json.load(response)
                headers = response.headers
        except urllib.error.HTTPError as error:
            if error.code in (400, 401, 404):
                raise
            headers, data = error.headers, None
        except (OSError, ValueError):
            headers, data = {}, None
        if data is None or int(headers.get('X-RateLimit-Remaining', 9)) < WORKERS:
            with gate:
                resume_at = max(resume_at, time.time() + float(headers.get('X-RateLimit-Reset-In', 1 + attempt)) + 0.2)
        if data is not None:
            return data
    raise SystemExit(f'ListenBrainz no responde: {path}')


def fetch(db, table, columns, pending, size, call):
    """Pide lo que falte en lotes y lo va guardando."""
    db.execute(f'CREATE TABLE IF NOT EXISTS {table} ({columns})')
    ids = [row[0] for row in db.execute(pending).fetchall()]
    chunks = [ids[i:i + size] for i in range(0, len(ids), size)]
    print(f'{table}: {len(ids)} en {len(chunks)} consultas', flush=True)
    with ThreadPoolExecutor(WORKERS) as pool:
        for i in range(0, len(chunks), 30):
            rows = [row for found in pool.map(call, chunks[i:i + 30]) for row in found]
            db.execute('BEGIN')
            # DuckDB inserta mucho más rápido desde un fichero que fila a fila.
            path = work / 'batch.json'
            path.write_text('\n'.join(json.dumps(row) for row in rows))
            names = [column.split()[0] for column in columns.split(', ')]
            types = ', '.join(f"{c.split()[0]}: '{c.split()[1]}'" for c in columns.split(', '))
            db.execute(f"INSERT INTO {table} SELECT {', '.join(names)} FROM read_json('{path}', format='newline_delimited', columns={{{types}}})")
            db.execute('COMMIT')
            print(f'  {min(i + 30, len(chunks))}/{len(chunks)}', time.strftime('%H:%M:%S'), flush=True)


def load(db, dump):
    csv = work / 'canonical.csv'
    if not csv.exists():
        with open(dump, 'rb') as file, tarfile.open(fileobj=zstandard.ZstdDecompressor().stream_reader(file), mode='r|') as tar:
            for member in tar:
                if member.name.endswith('canonical_musicbrainz_data.csv'):
                    with open(csv, 'wb') as target:
                        source = tar.extractfile(member)
                        while block := source.read(1 << 22):
                            target.write(block)
                    break
    # De cada canción de un artista se queda una sola versión: la de su disco principal.
    db.execute(f"""CREATE TABLE songs AS
        SELECT recording_mbid AS id, recording_name AS title, artist_credit_name AS artist, release_name AS album,
               split_part(trim(artist_mbids, '{{}}'), ',', 1) AS artist_id, combined_lookup AS lookup
        FROM read_csv('{csv}', header=true, all_varchar=true)
        QUALIFY row_number() OVER (PARTITION BY artist_credit_id, combined_lookup ORDER BY CAST(score AS BIGINT)) = 1""")
    csv.unlink()


def discography(artist):
    """Todas las canciones que MusicBrainz tiene de un artista. Admite una consulta por segundo."""
    offset, total = 0, 1
    while offset < total:
        saved = work / f'mb-{artist}-{offset}.json'
        if not saved.exists():
            query = urllib.parse.urlencode({'artist': artist, 'inc': 'artist-credits', 'fmt': 'json', 'limit': 100, 'offset': offset})
            for attempt in range(200):
                time.sleep(1.2)
                try:
                    with urllib.request.urlopen(urllib.request.Request(f'https://musicbrainz.org/ws/2/recording?{query}', headers={'User-Agent': 'soty-catalog/1.0'}), timeout=30) as response:
                        saved.write_text(json.dumps(json.load(response)))
                        break
                except (OSError, ValueError):
                    continue  # A ratos está saturado y responde 503.
            else:
                raise SystemExit('MusicBrainz no responde. Repite más tarde: sigue por donde iba')
        page = json.loads(saved.read_text())
        total, offset = page['recording-count'], offset + 100
        for song in page['recordings']:
            if not song.get('video'):
                yield {'id': song['id'], 'title': song['title'], 'artist': ''.join(c['name'] + c.get('joinphrase', '') for c in song['artist-credit']), 'artist_id': artist}


def favourites(db):
    """Apunta qué canciones son de los artistas elegidos y añade las que falten."""
    if db.execute("SELECT 1 FROM duckdb_tables() WHERE table_name = 'favourites'").fetchone():
        return
    plain = lambda column: f"regexp_replace(lower(strip_accents({column})), '[^\\p{{L}}\\p{{N}}$]', '', 'g')"
    artists = [row[0] for row in db.execute('''SELECT arg_max(artist_id, n) FROM (
        SELECT lower(artist) AS name, artist_id, count(*) AS n FROM songs WHERE lower(artist) IN (SELECT lower(unnest(?))) GROUP BY 1, 2
    ) GROUP BY name''', [FAVOURITES]).fetchall()]
    path = work / 'batch.json'
    found = []
    for artist in artists:
        found += discography(artist)
        print('  discografías:', len(found), time.strftime('%H:%M:%S'), flush=True)
    path.write_text('\n'.join(json.dumps(song) for song in found))
    db.execute('BEGIN')
    db.execute(f"""INSERT INTO songs (id, title, artist, album, artist_id, lookup)
        SELECT id, title, artist, '', artist_id, 'mb:' || {plain('artist')} || '|' || {plain('title')} FROM read_json('{path}', format='newline_delimited', columns={{id: 'VARCHAR', title: 'VARCHAR', artist: 'VARCHAR', artist_id: 'VARCHAR'}}) n
        WHERE id NOT IN (SELECT id FROM songs) AND {plain('artist')} || '|' || {plain('title')} NOT IN (
            SELECT {plain('artist')} || '|' || {plain('title')} FROM songs WHERE artist_id IN (SELECT unnest(?)) OR regexp_matches(artist, ?))
        QUALIFY row_number() OVER (PARTITION BY {plain('artist')}, {plain('title')} ORDER BY id) = 1""", [artists, CREDITED])
    db.execute('CREATE TABLE favourites AS SELECT id FROM songs WHERE artist_id IN (SELECT unnest(?)) OR regexp_matches(artist, ?)', [artists, CREDITED])
    db.execute('COMMIT')
    for saved in work.glob('mb-*.json'):
        saved.unlink()
    print('favoritos:', db.execute("SELECT count(*), count(*) FILTER (WHERE lookup LIKE 'mb:%') FROM favourites JOIN songs USING (id)").fetchone(), flush=True)


def main(dump):
    db = duckdb.connect(str(work / 'catalog.duckdb'))
    if not db.execute("SELECT 1 FROM duckdb_tables() WHERE table_name = 'songs'").fetchone():
        load(db, dump)
    print('canciones:', db.execute('SELECT count(*), count(DISTINCT artist_id) FROM songs').fetchone(), flush=True)

    fetch(db, 'artist_listens', 'id VARCHAR, listens BIGINT',
          'SELECT artist_id FROM songs WHERE artist_id NOT IN (SELECT id FROM artist_listens) GROUP BY 1 HAVING count(*) > 1 ORDER BY 1', 1000,
          lambda ids: [{'id': row['artist_mbid'], 'listens': row['total_listen_count'] or 0} for row in ask('popularity/artist', {'artist_mbids': ids})])

    favourites(db)
    db.execute(f"""CREATE OR REPLACE TABLE candidates AS
        SELECT id, artist_id, lookup, title FROM songs WHERE artist NOT LIKE '[%' AND NOT regexp_matches(title, '{VERSIONS}')""")
    db.execute(f"""CREATE OR REPLACE TABLE candidates AS
        SELECT c.id, c.artist_id, c.lookup, a.listens AS artist_listens, a.spanish FROM candidates c
        JOIN (SELECT id, listens, songs, spanish FROM artist_listens JOIN (
            SELECT artist_id, count(*) AS songs, avg(es) >= 0.18 AND avg(es) > 1.5 * avg(other) AS spanish FROM (
                SELECT artist_id, regexp_matches(title, '{SPANISH}')::INT AS es, regexp_matches(title, '{OTHERS}')::INT AS other FROM candidates
            ) GROUP BY 1
        ) ON artist_id = id) a
        ON a.id = c.artist_id WHERE {WORTH_IT}""")
    db.execute('''INSERT INTO candidates SELECT id, artist_id, lookup, 0, false FROM songs
        WHERE id IN (SELECT id FROM favourites) AND id NOT IN (SELECT id FROM candidates)''')

    fetch(db, 'song_listens', 'id VARCHAR, listens BIGINT',
          'SELECT id FROM candidates WHERE id NOT IN (SELECT id FROM song_listens) ORDER BY artist_listens DESC, id', 1000,
          lambda ids: [{'id': row['recording_mbid'], 'listens': row['total_listen_count'] or 0} for row in ask('popularity/recording', {'recording_mbids': ids})])

    def details(ids):
        rows = ask('metadata/recording/', {'recording_mbids': ids, 'inc': 'artist release'})
        for id in ids:
            row = rows.get(id) or {}
            release = row.get('release') or {}
            artists = (row.get('artist') or {}).get('artists') or [{}]
            date = (row.get('recording') or {}).get('first_release_date') or ''
            yield {'id': id, 'cover': release.get('caa_release_mbid') if release.get('caa_id') else None,
                   'year': int(date[:4]) if date[:4].isdigit() else release.get('year'), 'latin': int(artists[0].get('area') in LATIN), 'album': release.get('name')}

    fetch(db, 'details', 'id VARCHAR, cover VARCHAR, year INTEGER, latin INTEGER, album VARCHAR',
          f"""SELECT id FROM (
                  SELECT c.id, spanish, row_number() OVER (ORDER BY listens DESC, c.id) AS place, row_number() OVER (PARTITION BY artist_id ORDER BY listens DESC, c.id) AS best, listens, c.id IN (SELECT id FROM favourites) AS favourite
                  FROM candidates c JOIN song_listens l ON l.id = c.id WHERE listens >= 100 OR c.id IN (SELECT id FROM favourites)
              ) WHERE (favourite OR place <= {MAX_SONGS} OR best <= CASE WHEN spanish THEN {BEST_OF_SPANISH} ELSE {BEST_OF} END) AND id NOT IN (SELECT id FROM details)""", 500,
          lambda ids: list(details(ids)))

    # El orden lo dan los oyentes y no las escuchas: hay grupos con pocos oyentes que suman millones.
    fetch(db, 'song_users', 'id VARCHAR, users BIGINT', 'SELECT id FROM details WHERE id NOT IN (SELECT id FROM song_users) ORDER BY id', 1000,
          lambda ids: [{'id': row['recording_mbid'], 'users': row['total_user_count'] or 0} for row in ask('popularity/recording', {'recording_mbids': ids})])

    # Agrupadas por artista y disco se comprimen mejor; el orden lo da la columna de oyentes.
    rows = db.execute("""SELECT s.title, s.artist, coalesce(nullif(s.album, ''), d.album) AS album, d.cover, d.year, (d.latin = 1 OR coalesce(c.spanish, false))::INT, u.users
        FROM details d JOIN songs s ON s.id = d.id JOIN song_users u ON u.id = d.id LEFT JOIN candidates c ON c.id = d.id
        QUALIFY row_number() OVER (PARTITION BY s.lookup ORDER BY u.users DESC, s.id) = 1
        ORDER BY s.artist, 3, s.title""").fetchall()
    clean = lambda value: '' if value is None else ' '.join(str(value).split())
    OUT.parent.mkdir(parents=True, exist_ok=True)
    with open(OUT, 'wb') as raw, gzip.GzipFile(fileobj=raw, mode='wb', compresslevel=9, mtime=0, filename='') as packed, io.TextIOWrapper(packed, 'utf-8', newline='\n') as text:
        for row in rows:
            text.write('\t'.join(map(clean, row)) + '\n')
    print(f'{len(rows)} canciones, {sum(1 for r in rows if r[3])} con portada, {OUT.stat().st_size / 1e6:.1f} MB en {OUT}')


if __name__ == '__main__':
    if len(sys.argv) < 2:
        raise SystemExit(__doc__)
    work = Path(sys.argv[1])
    work.mkdir(parents=True, exist_ok=True)
    main(sys.argv[2] if len(sys.argv) > 2 else None)
