<?php

namespace Tests\Feature;

use App\Models\OwnCover;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class OwnCoverTest extends TestCase
{
    private const JPEG = '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDABsSFBcUERsXFhceHBsgKEIrKCUlKFE6PTBCYFVlZF9VXVtqeJmBanGQc1tdhbWGkJ6jq62rZ4C8ybqmx5moq6T/2wBDARweHigjKE4rK06kbl1upKSkpKSkpKSkpKSkpKSkpKSkpKSkpKSkpKSkpKSkpKSkpKSkpKSkpKSkpKSkpKSkpKT/wAARCAAIAAgDASIAAhEBAxEB/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVWV1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi4+Tl5ufo6erx8vP09fb3+Pn6/8QAHwEAAwEBAQEBAQEBAQAAAAAAAAECAwQFBgcICQoL/8QAtREAAgECBAQDBAcFBAQAAQJ3AAECAxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLRChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq8vP09fb3+Pn6/9oADAMBAAIRAxEAPwCnRRRQeuf/2Q==';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->at('2026-12-15 12:00');
        $this->user = User::factory()->create();
    }

    private function upload(string $image): TestResponse
    {
        return $this->call('POST', '/portadas', server: ['CONTENT_TYPE' => 'image/jpeg', 'HTTP_ACCEPT' => 'application/json'], content: $image);
    }

    private function save(?string $cover): TestResponse
    {
        $songs = $this->fiveSongs();
        $songs[0]['cover'] = $cover;

        return $this->put('/panel/2026', ['songs' => $songs]);
    }

    public function test_a_cover_can_be_added_and_is_kept_encrypted(): void
    {
        $image = base64_decode(self::JPEG);
        $cover = $this->actingAs($this->user)->upload($image)->assertCreated()->json('cover');

        $this->assertMatchesRegularExpression('/^propia-[0-9a-z]{26}$/', $cover);
        $this->assertStringNotContainsString(self::JPEG, DB::table('own_covers')->value('image'));

        $response = $this->get("/portadas/$cover")->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($image, $response->getContent());
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $this->save($cover)->assertSessionHasNoErrors();
        $this->assertSame($cover, $this->user->rankings()->sole()->songs[0]->cover);
    }

    public function test_only_its_owner_can_see_it_or_use_it(): void
    {
        $this->upload(base64_decode(self::JPEG))->assertUnauthorized();
        $cover = $this->actingAs($this->user)->upload(base64_decode(self::JPEG))->json('cover');

        $this->actingAs(User::factory()->create())->get("/portadas/$cover")->assertNotFound();
        $this->save($cover)->assertSessionHasErrors('songs.0.cover');
        $this->save('propia-'.str_repeat('0', 26))->assertSessionHasErrors('songs.0.cover');

        auth()->logout();
        $this->get("/portadas/$cover")->assertRedirect('/login');
    }

    public function test_only_small_jpegs_are_accepted(): void
    {
        $this->actingAs($this->user);
        $jpeg = base64_decode(self::JPEG);

        // La anchura y la altura están justo después de la marca FFC0.
        $huge = substr_replace($jpeg, "\xFF\xFF\xFF\xFF", strpos($jpeg, "\xFF\xC0") + 5, 4);

        foreach (['', 'texto', '<svg onload=alert(1)>', "\x89PNG\r\n\x1a\n", "\xFF\xD8\xFFmentira", $huge, $jpeg.str_repeat('a', 200_000)] as $image) {
            $this->upload($image)->assertUnprocessable();
        }
        $this->assertDatabaseCount('own_covers', 0);
    }

    public function test_covers_that_were_never_saved_are_cleaned_up(): void
    {
        $this->actingAs($this->user);
        $used = $this->upload(base64_decode(self::JPEG))->json('cover');
        $unused = $this->upload(base64_decode(self::JPEG))->json('cover');
        $this->save($used);
        $other = User::factory()->create()->ownCovers()->create(['image' => 'x']);

        $this->travel(2)->days();
        $new = $this->upload(base64_decode(self::JPEG))->json('cover');

        $this->assertEqualsCanonicalizing([$used, $other->id, $new], OwnCover::pluck('id')->all());
        $this->assertNotContains($unused, OwnCover::pluck('id')->all());
    }

    public function test_they_go_with_the_data_and_disappear_with_the_account(): void
    {
        $this->actingAs($this->user);
        $cover = $this->upload(base64_decode(self::JPEG))->json('cover');
        $this->post('/user/confirm-password', ['password' => 'password']);

        $data = json_decode($this->get('/cuenta/mis-datos')->streamedContent(), true);
        $this->assertSame('data:image/jpeg;base64,'.self::JPEG, $data['portadas_propias'][$cover]);

        $this->delete('/cuenta', ['password' => 'password']);
        $this->assertDatabaseCount('own_covers', 0);
    }
}
