<?php

namespace Tests\Feature;

use App\Models\User;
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

        $this->at('2026-12-15 12:00');
        $this->user = User::factory()->create();
    }

    private function track(string $title, string $artist = 'Isabel Aaiún', ?string $cover = self::COVER): array
    {
        return ['title' => $title, 'artist' => ['name' => $artist], 'album' => ['title' => 'Un disco', 'md5_image' => $cover]];
    }

    public function test_search_and_covers_require_login(): void
    {
        $this->get('/canciones?q=potra')->assertRedirect('/login');
        $this->get('/portadas/'.self::COVER.'/500')->assertRedirect('/login');
        Http::assertNothingSent();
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
        $response->assertExactJson(['songs' => [
            ['title' => 'Potra Salvaje', 'artist' => 'Isabel Aaiún', 'album' => 'Un disco', 'cover' => self::COVER],
            ['title' => 'Otra', 'artist' => 'Isabel Aaiún', 'album' => 'Un disco', 'cover' => null],
        ]]);

        $this->getJson('/canciones?q=POTRA')->assertOk();
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => ! str_contains($request->url(), $this->user->email) && ! $request->hasHeader('Cookie'));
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
