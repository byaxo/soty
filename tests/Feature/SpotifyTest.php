<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SpotifyTest extends TestCase
{
    private const ID = '6WatFBLVB0x077xWeoVc2k';

    private const IMAGE = 'https://i.scdn.co/image/ab67616d0000b273491678beaffcefac517a699e';

    private const SMALL = 'https://i.scdn.co/image/ab67616d00001e02491678beaffcefac517a699e';

    private const JPEG = "\xFF\xD8\xFF\xE0imagen";

    private const TOKEN = ['access_token' => 'token-de-prueba', 'token_type' => 'Bearer', 'expires_in' => 3600];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.spotify' => ['id' => 'id', 'secret' => 'secreto', 'market' => 'ES']]);
        $this->at('2026-12-15 12:00');
        $this->actingAs($this->user = User::factory()->create());
    }

    private function track(string $id = self::ID, string $image = self::IMAGE): array
    {
        return [
            'id' => $id,
            'name' => 'Si Antes Te Hubiera Conocido',
            'artists' => [['name' => 'KAROL G'], ['name' => 'Otra']],
            'album' => ['name' => 'Un disco', 'images' => [
                ['url' => $image, 'width' => 640, 'height' => 640],
                ['url' => self::SMALL, 'width' => 300, 'height' => 300],
            ]],
        ];
    }

    private function fake(array $api, array $images = []): void
    {
        Http::fake([
            'accounts.spotify.com/api/token' => Http::response(self::TOKEN),
            ...$api,
            ...$images,
        ]);
    }

    public function test_search_uses_spotify_with_one_token_and_reveals_nothing_about_the_user(): void
    {
        $this->fake(['api.spotify.com/v1/search*' => Http::response(['tracks' => ['items' => [$this->track(), null, $this->track('no-vale')]]])]);

        $this->getJson('/canciones?q=karol')->assertOk()->assertExactJson(['more' => false, 'songs' => [
            ['title' => 'Si Antes Te Hubiera Conocido', 'artist' => 'KAROL G, Otra', 'album' => 'Un disco', 'cover' => self::ID],
        ]]);
        $this->getJson('/canciones?q=karol g')->assertOk();
        $this->getJson('/canciones?q=KAROL')->assertOk();

        // Una clave y dos búsquedas: la tercera sale de la caché.
        Http::assertSentCount(3);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://accounts.spotify.com/api/token'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('id:secreto'))
            && $request['grant_type'] === 'client_credentials');
        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://api.spotify.com/v1/search')
            && $request->hasHeader('Authorization', 'Bearer token-de-prueba')
            && $request['type'] === 'track' && $request['limit'] === 10 && $request['market'] === 'ES');
        Http::assertNotSent(fn (Request $request) => str_contains($request->url().$request->body(), $this->user->username) || $request->hasHeader('Cookie'));
        $this->assertStringNotContainsString('token-de-prueba', Cache::get('spotify:token'));
    }

    public function test_covers_pick_the_right_size_and_look_the_song_up_only_once(): void
    {
        $this->fake(
            ['api.spotify.com/v1/tracks/'.self::ID.'*' => Http::response($this->track())],
            [self::IMAGE => Http::response(self::JPEG), self::SMALL => Http::response(self::JPEG)],
        );

        foreach ([250, 500, 1000] as $size) {
            $this->get('/portadas/'.self::ID."/$size")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        }

        $sent = Http::recorded()->map(fn ($pair) => strtok($pair[0]->url(), '?'));
        $this->assertSame([1, 1, 2], [
            $sent->filter(fn ($url) => str_contains($url, '/tracks/'))->count(),
            $sent->filter(fn ($url) => $url === self::SMALL)->count(),
            $sent->filter(fn ($url) => $url === self::IMAGE)->count(),
        ]);
    }

    public function test_covers_never_come_from_another_host_or_catalog(): void
    {
        $images = $this->track(image: 'https://i.scdn.co.malo.example/image/abc');
        $images['album']['images'][1]['url'] = 'http://169.254.169.254/image/abc';
        $this->fake(['api.spotify.com/v1/tracks/*' => Http::response($images)]);

        $this->get('/portadas/'.self::ID.'/500')->assertNotFound();
        // Una portada de Deezer no se mezcla con las de Spotify.
        $this->get('/portadas/0123456789abcdef0123456789abcdef/500')->assertNotFound();
        Http::assertSentCount(2);
    }

    public function test_it_stops_asking_when_spotify_says_so(): void
    {
        $this->fake(['api.spotify.com/*' => Http::sequence()
            ->push(['error' => ['status' => 429]], 429, ['Retry-After' => '30'])
            ->push(['tracks' => ['items' => [$this->track()]]])]);

        $this->getJson('/canciones?q=karol')->assertServiceUnavailable();
        $this->getJson('/canciones?q=karol')->assertServiceUnavailable();
        Http::assertSentCount(2);

        $this->travel(31)->seconds();
        $this->getJson('/canciones?q=karol')->assertOk()->assertJsonCount(1, 'songs');
    }

    public function test_wrong_keys_are_not_retried_on_every_search(): void
    {
        Http::fake(['accounts.spotify.com/*' => Http::response(['error' => 'invalid_client'], 400)]);

        $this->getJson('/canciones?q=karol')->assertServiceUnavailable();
        $this->getJson('/canciones?q=rosalia')->assertServiceUnavailable();
        Http::assertSentCount(1);
    }

    public function test_songs_are_credited_and_linked_everywhere(): void
    {
        $songs = $this->fiveSongs();
        $songs[0]['cover'] = self::ID;
        $this->put('/panel/2026', ['songs' => $songs])->assertRedirect('/panel/2026/favorita');

        $link = 'https://open.spotify.com/track/'.self::ID;
        foreach (['/panel', '/panel/2026/favorita', '/panel/2026/historias'] as $page) {
            $this->get($page)->assertOk()->assertSee($link)->assertSee('/spotify-black.svg');
        }
        $this->get('/panel/2026')->assertSee('data-source="Spotify"', false);
        $this->get('/seguridad')->assertSee('son de Spotify')->assertDontSee('Deezer');
        $this->get('/terminos')->assertSee('https://www.spotify.com')->assertDontSee('Deezer');
    }

    public function test_there_are_no_hits_with_spotify_and_nothing_is_asked(): void
    {
        Http::fake();

        $this->getJson('/canciones/populares')->assertOk()->assertExactJson(['songs' => []]);
        Http::assertNothingSent();
    }

    public function test_without_keys_the_catalog_is_the_open_one_and_shows_no_spotify_brand(): void
    {
        config(['services.spotify.secret' => '']);
        $this->ranking($this->user);

        $this->get('/panel/2026')->assertSee('data-source="MusicBrainz"', false);
        $this->get('/panel')->assertDontSee('/spotify-black.svg');
        $this->get('/seguridad')->assertSee('MusicBrainz')->assertDontSee('Spotify');
    }
}
