<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Catalog\FullIndex;
use App\Support\Catalog\SongIndex;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class OpenCatalogTest extends TestCase
{
    private const COVER = '1dc2a2d8-7155-4260-b765-acb8be02178f';

    private const OTHER = '2f9b427d-cc6e-4465-9f70-9d2109381db0';

    private const JPEG = "\xFF\xD8\xFF\xE0imagen";

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/soty-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->folder);
        config(['soty.index' => "$this->folder/songs.sqlite", 'soty.covers' => "$this->folder/covers", 'soty.full' => "$this->folder/todas/todas.sqlite"]);
        $this->app->forgetInstance(SongIndex::class);
        $this->app->forgetInstance(FullIndex::class);

        // título, artista, disco, portada, año, latina, escuchas
        $songs = [
            ['Berghain', 'ROSALÍA, Björk & Yves Tumor', 'LUX', self::COVER, 2025, 1, 38043],
            ['La perla', 'ROSALÍA', 'LUX', self::COVER, 2025, 1, 30000],
            ['Rosalia', 'Otra gente', 'Un disco', '', 1998, 0, 40],
            ['Golden Brown', 'The Stranglers', 'La folie', self::OTHER, 1982, 0, 900000],
            ['Golden', 'HUNTR/X', 'KPop Demon Hunters', self::OTHER, 2025, 0, 105112],
            ['Golden Hour', 'JVKE', 'this is what', self::OTHER, 2022, 0, 200000],
            ['Golden Lady', 'Stevie Wonder', 'Innervisions', '', 1973, 0, 190000],
        ];
        File::put("$this->folder/songs.tsv.gz", gzencode(implode("\n", array_map(fn ($song) => implode("\t", $song), $songs))."\n"));
        $this->assertSame(7, $this->app->make(SongIndex::class)->build("$this->folder/songs.tsv.gz"));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    private function titles(string $query): array
    {
        return array_column($this->getJson('/canciones?q='.urlencode($query))->assertOk()->json('songs'), 'title');
    }

    public function test_common_searches_are_answered_here_and_the_exact_title_wins(): void
    {
        Http::fake();

        $this->assertSame(['Golden', 'Golden Brown', 'Golden Hour', 'Golden Lady'], $this->titles('golden'));
        $this->assertSame('Golden Hour', $this->titles('  GÓLDEN   ')[2]);
        Http::assertNothingSent();
    }

    public function test_accents_order_and_half_written_words_do_not_matter(): void
    {
        Http::fake(['labs.api.listenbrainz.org/*' => Http::response([])]);

        $this->assertSame(['Berghain'], $this->titles('rosalia berg'));
        $this->assertSame(['La perla'], $this->titles('perla rosalía'));
        $this->assertSame(['Berghain', 'La perla', 'Rosalia'], $this->titles('rosalia'));
    }

    public function test_a_whole_discography_can_be_browsed_page_by_page(): void
    {
        Http::fake();
        $lines = array_map(fn (int $i) => implode("\t", ["Tema $i".($i % 5 ? '' : ' (remix)'), 'Skrillex', 'Disco', '', 2012, 0, 5000 - $i]), range(1, 600));
        File::put("$this->folder/songs.tsv.gz", gzencode(implode("\n", $lines)."\n"));
        $this->app->make(SongIndex::class)->build("$this->folder/songs.tsv.gz");

        $first = $this->getJson('/canciones?q=skrillex')->assertJsonPath('more', true)->json('songs');
        $this->assertCount(12, $first);
        $this->assertSame([], preg_grep('/remix/', array_column($first, 'title')));

        $titles = array_column($first, 'title');
        for ($page = 1, $more = true; $more; $page++) {
            $response = $this->getJson("/canciones?q=skrillex&pagina=$page")->assertOk();
            $this->assertNotEmpty($response->json('songs'));
            array_push($titles, ...array_column($response->json('songs'), 'title'));
            $more = $response->json('more');
        }
        $this->assertCount(600, $titles);
        $this->assertCount(600, array_unique($titles));

        $this->getJson('/canciones?q=skrillex&pagina=99')->assertExactJson(['more' => false, 'songs' => []]);
        $this->getJson('/canciones?q=skrillex&pagina=-1')->assertUnprocessable();
        Http::assertNothingSent();
    }

    /** Un volcado como el de MusicBrainz, con lo justo. */
    private function dump(array $songs): string
    {
        $folder = "$this->folder/musicbrainz-canonical-dump-20261217-080003/canonical";
        File::ensureDirectoryExists($folder);
        $csv = fopen("$folder/canonical_musicbrainz_data.csv", 'w');
        fputcsv($csv, ['id', 'artist_credit_id', 'artist_mbids', 'artist_credit_name', 'release_mbid', 'release_name', 'recording_mbid', 'recording_name', 'combined_lookup', 'score'], escape: '');
        foreach ($songs as $i => [$credit, $artist, $release, $album, $title]) {
            fputcsv($csv, [$i + 1, $credit, 'x', $artist, $release, $album, 'x', $title, 'x', 1], escape: '');
        }
        fclose($csv);
        File::put("$folder/otra.csv", 'nada');
        $file = "$this->folder/musicbrainz-canonical-dump-20261217-080003.tar.zst";
        Process::path($this->folder)->run('tar -cf - musicbrainz-canonical-dump-20261217-080003 | zstd -q -f -o '.escapeshellarg($file))->throw();

        return $file;
    }

    public function test_everything_in_musicbrainz_can_be_imported_and_goes_after_the_most_listened(): void
    {
        Http::fake(['labs.api.listenbrainz.org/*' => Http::response([])]);
        $dump = $this->dump([
            [7, 'Grupo de Barrio', self::COVER, 'Maqueta', 'Golden, "la buena"'],
            [7, 'Grupo de Barrio', self::COVER, 'Maqueta', "Dos\nlíneas"],
            [7, 'Grupo de Barrio', self::OTHER, 'Otro', 'Canción escondida'],
            [9, 'The Stranglers', self::OTHER, 'La folie', 'Golden Brown'],
        ]);

        $this->artisan('catalog:full', ['--file' => $dump])->assertSuccessful();
        $this->assertFileExists($dump);

        $this->assertSame(['Golden', 'Golden Brown', 'Golden Hour', 'Golden Lady', 'Golden, "la buena"'], $this->titles('golden'));
        $this->assertSame([['title' => 'Canción escondida', 'artist' => 'Grupo de Barrio', 'album' => 'Otro', 'cover' => self::OTHER]], $this->getJson('/canciones?q=cancion+escon')->json('songs'));
        $this->assertSame(['Golden, "la buena"', 'Dos líneas', 'Canción escondida'], $this->titles('grupo barrio'));
        $this->assertSame([], $this->titles('" OR title:*'));
    }

    public function test_the_imported_songs_can_be_browsed_page_by_page_without_gaps(): void
    {
        Http::fake();
        $lines = array_map(fn (int $i) => implode("\t", ["Propia $i", 'Skrillex', 'Disco', '', 2012, 0, 5000 - $i]), range(1, 430));
        File::put("$this->folder/songs.tsv.gz", gzencode(implode("\n", $lines)."\n"));
        $this->app->make(SongIndex::class)->build("$this->folder/songs.tsv.gz");
        $this->artisan('catalog:full', ['--file' => $this->dump(array_map(fn (int $i) => [1, 'Skrillex', self::COVER, 'Disco', "Resto $i"], range(1, 150)))])->assertSuccessful();

        $titles = $this->titles('skrillex');
        for ($page = 1, $more = true; $more; $page++) {
            $response = $this->getJson("/canciones?q=skrillex&pagina=$page")->assertOk();
            array_push($titles, ...array_column($response->json('songs'), 'title'));
            $more = $response->json('more');
        }
        $this->assertCount(580, $titles);
        $this->assertCount(580, array_unique($titles));
        $this->assertStringStartsWith('Resto', end($titles));
    }

    public function test_a_damaged_dump_leaves_the_previous_songs_alone(): void
    {
        Http::fake(['labs.api.listenbrainz.org/*' => Http::response([])]);
        $dump = $this->dump([[1, 'Alguien', self::COVER, 'Disco', 'La de siempre']]);
        $this->artisan('catalog:full', ['--file' => $dump])->assertSuccessful();

        File::put($dump, substr(File::get($dump), 0, 60));
        $this->artisan('catalog:full', ['--file' => $dump])->assertFailed();
        $this->app->forgetInstance(FullIndex::class);
        $this->assertSame(['La de siempre'], $this->titles('de siempre'));
    }

    public function test_the_dump_is_downloaded_checked_and_deleted(): void
    {
        $name = 'musicbrainz-canonical-dump-20261217-080003';
        $dump = $this->dump([[1, 'Alguien', self::COVER, 'Disco', 'Bajada de la red']]);
        $target = "$this->folder/todas/$name.tar.zst";
        Http::fake([
            '*/canonical_data/' => Http::response("<a href=\"musicbrainz-canonical-dump-20261217-080002/\"></a><a href=\"$name/\"></a>"),
            "*/$name.tar.zst.sha256" => Http::sequence()->push('no cuadra')->push(hash_file('sha256', $dump)),
            'labs.api.listenbrainz.org/*' => Http::response([]),
        ]);
        Process::fake(function ($process) use ($dump, $target, $name) {
            $this->assertSame("https://data.metabrainz.org/pub/musicbrainz/canonical_data/$name/$name.tar.zst", end($process->command));
            File::copy($dump, $target);

            return Process::result();
        });

        // La primera vez la suma no cuadra: no se usa y no se queda.
        $this->artisan('catalog:full')->assertFailed();
        $this->assertFileDoesNotExist($target);
        $this->artisan('catalog:full')->assertSuccessful();
        $this->assertFileDoesNotExist($target);
        $this->assertSame(['Bajada de la red'], $this->titles('bajada red'));
    }

    public function test_an_album_without_cover_is_not_asked_for_every_time(): void
    {
        Http::fake(['coverartarchive.org/*' => Http::response('', 404)]);

        $this->get('/portadas/'.self::COVER.'/250')->assertNotFound();
        $this->get('/portadas/'.self::COVER.'/250')->assertNotFound();
        Http::assertSentCount(1);

        $this->travel(2)->hours();
        $this->get('/portadas/'.self::COVER.'/250')->assertNotFound();
        Http::assertSentCount(2);
    }

    public function test_made_up_covers_leave_nothing_on_the_disk(): void
    {
        Http::fake(['coverartarchive.org/*' => Http::response('', 404)]);

        for ($i = 0; $i < 50; $i++) {
            $this->get(sprintf('/portadas/%08x-0000-4000-8000-000000000000/250', $i))->assertNotFound();
        }

        $this->assertDirectoryDoesNotExist("$this->folder/covers");
    }

    public function test_the_empty_files_of_older_versions_are_cleared(): void
    {
        $file = fn (string $cover) => "$this->folder/covers/".substr($cover, 0, 2)."/$cover-250.jpg";
        foreach ([self::COVER, self::OTHER] as $cover) {
            File::ensureDirectoryExists(dirname($file($cover)));
            File::put($file($cover), '');
        }
        Http::fake([
            'coverartarchive.org/release/'.self::COVER.'/*' => Http::response('', 404),
            'coverartarchive.org/*' => Http::response(self::JPEG),
        ]);

        $this->get('/portadas/'.self::COVER.'/250')->assertNotFound();
        $this->assertFileDoesNotExist($file(self::COVER));

        $this->get('/portadas/'.self::OTHER.'/250')->assertOk();
        $this->assertStringEqualsFile($file(self::OTHER), self::JPEG);
    }

    public function test_what_is_typed_is_never_read_as_a_search_operator(): void
    {
        Http::fake(['labs.api.listenbrainz.org/*' => Http::response([])]);

        foreach (['" OR title:*', 'golden NOT hour"', "x'; DROP TABLE songs;--", 'NEAR(a b)', '***', '¿¿??', "\u{1F3B5}\u{1F3B5}"] as $query) {
            $this->titles($query);
        }
        $this->assertCount(4, $this->titles('golden'));
    }

    public function test_unknown_songs_are_looked_up_outside_without_saying_who_asks(): void
    {
        $id = '3b0c03a0-d334-43a1-b501-4a7aa29f1459';
        $known = '6f33dc05-cdc0-4a2f-8039-e8fed082eec6';
        Http::fake([
            'labs.api.listenbrainz.org/*' => Http::response([
                ['recording_mbid' => $id, 'recording_name' => 'Nueva (versión rara)', 'artist_credit_name' => 'Nadie', 'release_name' => 'Uno'],
                ['recording_mbid' => $known, 'recording_name' => 'Nueva', 'artist_credit_name' => 'Alguien', 'release_name' => 'Dos'],
                ['recording_mbid' => 'no vale', 'recording_name' => 'Falsa', 'artist_credit_name' => 'X'],
            ]),
            'api.listenbrainz.org/1/metadata/*' => Http::response([$known => ['release' => ['caa_id' => 5, 'caa_release_mbid' => self::OTHER]], $id => ['release' => ['caa_release_mbid' => self::COVER]]]),
            'api.listenbrainz.org/1/popularity/*' => Http::response([['recording_mbid' => $known, 'total_user_count' => 500], ['recording_mbid' => $id, 'total_user_count' => null]]),
        ]);

        $this->getJson('/canciones?q=nueva')->assertOk()->assertExactJson(['more' => false, 'songs' => [
            ['title' => 'Nueva', 'artist' => 'Alguien', 'album' => 'Dos', 'cover' => self::OTHER],
            ['title' => 'Nueva (versión rara)', 'artist' => 'Nadie', 'album' => 'Uno', 'cover' => null],
        ]]);
        $this->titles('nueva');
        Http::assertSentCount(3);
        Http::assertNotSent(fn (Request $request) => $request->hasHeader('Cookie') || $request->hasHeader('X-Forwarded-For'));
    }

    public function test_the_whole_catalog_can_be_searched_on_request(): void
    {
        Sleep::fake(syncWithCarbon: true);
        $ids = array_map(fn (int $i) => sprintf('%08d-0000-4000-8000-000000000000', $i), range(1, 3));
        $song = fn (string $id, string $title, string $artist) => ['id' => $id, 'title' => $title, 'artist-credit' => [['name' => $artist, 'joinphrase' => ' & '], ['name' => 'Otro', 'joinphrase' => '']], 'releases' => [['title' => 'Disco']]];
        Http::fake([
            'musicbrainz.org/*' => Http::sequence()->push('ocupado', 503)->push(['recordings' => [
                $song($ids[0], 'Golden rara', 'Uno'), $song($ids[1], 'Golden famosa', 'Dos'), $song($ids[2], 'Nada que ver', 'Tres'), ['id' => 'mal'],
            ]]),
            'api.listenbrainz.org/1/metadata/*' => Http::response([]),
            'api.listenbrainz.org/1/popularity/*' => Http::response([['recording_mbid' => $ids[1], 'total_user_count' => 9]]),
        ]);

        $this->assertCount(4, $this->titles('golden'));
        Http::assertNothingSent();

        $songs = $this->getJson('/canciones?q=golden&todo=1')->assertOk()->json('songs');
        $this->assertSame(['Golden', 'Golden Brown', 'Golden Hour', 'Golden Lady', 'Golden famosa', 'Golden rara'], array_column($songs, 'title'));
        $this->assertSame('Dos & Otro', $songs[4]['artist']);

        // Otra cuenta que busque lo mismo no vuelve a molestar a MusicBrainz.
        $this->getJson('/canciones?q=golden&todo=1');
        Http::assertSentCount(4);
    }

    public function test_it_still_works_if_the_outside_does_not_answer(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->assertSame(['La perla'], $this->titles('perla'));
        $this->getJson('/canciones?q=desconocida')->assertServiceUnavailable();
    }

    public function test_hits_are_recent_have_a_cover_and_one_song_per_artist(): void
    {
        Http::fake();

        $this->assertSame(['Berghain', 'Golden'], array_column($this->getJson('/canciones/populares')->assertOk()->json('songs'), 'title'));
    }

    public function test_covers_are_fetched_once_and_kept(): void
    {
        Http::fake([
            'coverartarchive.org/release/'.self::COVER.'/front-250' => Http::response('', 307, ['Location' => 'https://archive.org/download/x.jpg']),
            'dn711103.ca.archive.org/*' => Http::response(self::JPEG),
            'archive.org/*' => Http::response('', 302, ['Location' => 'https://dn711103.ca.archive.org/0/x.jpg']),
        ]);

        foreach ([1, 2] as $_) {
            $this->assertSame(self::JPEG, $this->get('/portadas/'.self::COVER.'/250')->assertOk()->assertHeader('Content-Type', 'image/jpeg')->getContent());
        }
        Http::assertSentCount(3);
    }

    public function test_covers_never_lead_to_other_servers_nor_keep_other_files(): void
    {
        foreach (['https://evil.example/x.jpg', 'http://archive.org/x.jpg', 'https://archive.org.evil.example/x', 'https://archive.org:8443/x', 'https://169.254.169.254/', 'file:///etc/passwd', '/relativa', ''] as $target) {
            Http::swap(new Factory);
            Http::preventStrayRequests();
            Http::fake(['coverartarchive.org/*' => Http::response('', 307, ['Location' => $target])]);
            $this->get('/portadas/'.self::COVER.'/500')->assertNotFound();
        }

        Http::swap(new Factory);
        Http::fake(['coverartarchive.org/*' => Http::response('<script>alert(1)</script>')]);
        $this->get('/portadas/'.self::COVER.'/500')->assertNotFound();
        $this->assertDirectoryDoesNotExist("$this->folder/covers");

        foreach (['0123456789abcdef0123456789abcdef', '1DC2A2D8-7155-4260-b765-acb8be02178f', '------------------------------------'] as $cover) {
            $this->get("/portadas/$cover/250")->assertNotFound();
        }
    }

    public function test_the_chosen_cover_is_saved_with_the_ranking(): void
    {
        $this->at('2026-12-15 12:00');
        $user = User::factory()->create();
        $songs = $this->fiveSongs();
        $songs[0]['cover'] = self::COVER;

        $this->actingAs($user)->put('/panel/2026', ['songs' => $songs])->assertSessionHasNoErrors();
        $this->assertSame(self::COVER, $user->rankings()->sole()->songs[0]->cover);
    }
}
