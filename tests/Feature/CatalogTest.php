<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    private const COVER = '0123456789abcdef0123456789abcdef';

    private const JPEG = "\xFF\xD8\xFF\xE0imagen";

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config(['soty.catalog' => 'deezer']);

        $this->at('2026-12-15 12:00');
        $this->user = User::factory()->create();
    }

    private function track(string $title, string $artist = 'Isabel Aaiún', ?string $cover = self::COVER): array
    {
        return ['title' => $title, 'artist' => ['name' => $artist], 'album' => ['title' => 'Un disco', 'md5_image' => $cover]];
    }

    public function test_visitors_can_search_and_see_covers_without_an_account(): void
    {
        Http::fake([
            'api.deezer.com/search*' => Http::response(['data' => [$this->track('Potra Salvaje')]]),
            'cdn-images.dzcdn.net/*' => Http::response(self::JPEG),
        ]);

        $this->getJson('/canciones?q=potra')->assertOk()->assertJsonPath('songs.0.title', 'Potra Salvaje');
        $cover = $this->get('/portadas/'.self::COVER.'/250')->assertOk();
        $this->assertStringContainsString('max-age=3600', $cover->headers->get('Cache-Control'));
    }

    public function test_visitors_are_limited_by_address(): void
    {
        Http::fake(['api.deezer.com/*' => Http::response(['data' => []])]);

        foreach (range(1, 60) as $i) {
            $this->getJson('/canciones?q=potra')->assertOk();
        }
        $this->getJson('/canciones?q=potra')->assertTooManyRequests();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])->getJson('/canciones?q=potra')->assertOk();
    }

    public function test_hits_alternate_both_lists_and_survive_if_one_fails(): void
    {
        $fuego = Http::response(['data' => [$this->track('A1'), $this->track('A2'), $this->track('Sin portada', cover: null)]]);
        Http::fake([
            'api.deezer.com/playlist/178699142/*' => $fuego,
            'api.deezer.com/playlist/13650084141/*' => Http::sequence()
                ->push(['data' => [$this->track('B1'), $this->track('B2')]])->push(['error' => ['code' => 4]]),
        ]);

        $titles = fn () => array_column($this->getJson('/canciones/populares')->assertOk()->json('songs'), 'title');
        $this->assertSame(['A1', 'B1', 'A2', 'B2'], $titles());

        Cache::flush();
        $this->assertSame(['A1', 'A2'], $titles());
    }

    public function test_search_returns_clean_unique_songs_and_is_cached(): void
    {
        Http::fake(['api.deezer.com/*' => Http::response(['data' => [
            $this->track('Potra Salvaje'),
            $this->track('potra salvaje'),
            $this->track('Otra', cover: '../../etc/passwd'),
            ['title' => 'Sin artista'],
        ]])]);

        $response = $this->actingAs($this->user)->getJson('/canciones?q=potra')->assertOk();
        $response->assertExactJson(['more' => false, 'songs' => [
            ['title' => 'Potra Salvaje', 'artist' => 'Isabel Aaiún', 'album' => 'Un disco', 'cover' => self::COVER],
            ['title' => 'Otra', 'artist' => 'Isabel Aaiún', 'album' => 'Un disco', 'cover' => null],
        ]]);

        $this->getJson('/canciones?q=POTRA')->assertOk();
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => ! str_contains($request->url(), $this->user->username) && ! $request->hasHeader('Cookie'));
    }

    public function test_originals_come_before_remixes_unless_asked_for(): void
    {
        Http::fake(['api.deezer.com/*' => Http::response(['data' => [
            $this->track('Potra Salvaje (Hard Remix)'), $this->track('Potra Salvaje'),
        ]])]);
        $this->actingAs($this->user);

        $this->getJson('/canciones?q=potra')->assertJsonPath('songs.0.title', 'Potra Salvaje');
        $this->getJson('/canciones?q=potra remix')->assertJsonPath('songs.0.title', 'Potra Salvaje (Hard Remix)');
    }

    public function test_search_reports_when_the_catalog_fails_and_does_not_cache_it(): void
    {
        Http::fakeSequence('api.deezer.com/*')
            ->push(['error' => ['code' => 4, 'message' => 'Quota limit exceeded']])
            ->push(['data' => [$this->track('Potra Salvaje')]]);

        $this->actingAs($this->user)->getJson('/canciones?q=potra')->assertServiceUnavailable();
        $this->getJson('/canciones?q=potra')->assertOk()->assertJsonCount(1, 'songs');
    }

    public function test_search_validates_and_limits_requests(): void
    {
        Http::fake(['api.deezer.com/*' => Http::response(['data' => []])]);
        $this->actingAs($this->user);

        $this->getJson('/canciones?q=a')->assertUnprocessable();
        $this->getJson('/canciones?q[]=potra')->assertUnprocessable();
        foreach (range(1, 58) as $i) {
            $this->getJson('/canciones?q=potra')->assertOk();
        }
        $this->getJson('/canciones?q=potra')->assertTooManyRequests();
    }

    public function test_covers_come_only_from_the_expected_host_and_must_be_jpeg(): void
    {
        Http::fake([
            'cdn-images.dzcdn.net/images/cover/'.self::COVER.'/500x500*' => Http::response(self::JPEG),
            'cdn-images.dzcdn.net/*' => Http::response('<script>alert(1)</script>'),
        ]);
        $this->actingAs($this->user);

        $response = $this->get('/portadas/'.self::COVER.'/500')->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame(self::JPEG, $response->getContent());
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));

        $this->get('/portadas/'.self::COVER.'/1000')->assertNotFound();
        foreach (['/portadas/'.self::COVER.'/9999', '/portadas/hola/500', '/portadas/'.strtoupper(self::COVER).'/500'] as $url) {
            $this->get($url)->assertNotFound();
        }
        Http::assertSentCount(2);
    }

    public function test_a_song_keeps_its_cover_and_rejects_anything_else(): void
    {
        $this->actingAs($this->user);
        $songs = $this->fiveSongs();
        $songs[0]['cover'] = self::COVER;

        $this->put('/panel/2026', ['songs' => $songs])->assertRedirect('/panel/2026/favorita');
        $this->assertSame([self::COVER, null], $this->user->rankings()->first()->songs->take(2)->pluck('cover')->all());
        $this->get('/panel/2026')->assertSee(self::COVER);
        $this->get('/panel/2026/historias')->assertSee(self::COVER);

        $songs[0]['cover'] = 'https://malo.example/x.jpg';
        $this->put('/panel/2026', ['songs' => $songs])->assertSessionHasErrors('songs.0.cover');
    }
}
