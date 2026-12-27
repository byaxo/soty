<?php

namespace Tests\Feature;

use App\Models\Friendship;
use App\Models\Ranking;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SocialTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->at('2026-12-31 12:00');
        $this->user = User::factory()->create(['username' => 'marta', 'name' => 'Marta']);
        $this->actingAs($this->user);
    }

    private function person(string $username, int $tops = 1, string $visibility = 'todos', bool $ranked = true): User
    {
        $user = User::factory()->create(['username' => $username, 'name' => ucfirst($username), 'visibility' => $visibility, 'ranked' => $ranked]);

        for ($month = 1; $month <= $tops; $month++) {
            $this->ranking($user, 2026, $month);
        }

        return $user;
    }

    private function befriend(User $other): void
    {
        (new Friendship)->forceFill(['user_id' => $other->id, 'friend_id' => $this->user->id, 'accepted_at' => now()])->save();
    }

    private function custom(User $user, string $title = 'Para llorar'): Ranking
    {
        $ranking = $user->customTops()->create(['year' => Ranking::CUSTOM, 'month' => 1, 'title' => $title]);
        $ranking->replaceSongs($this->fiveSongs());

        return $ranking;
    }

    /** @return array<string, mixed> */
    private function profile(array $changes = []): array
    {
        return [...['name' => 'Marta', 'bio' => '', 'avatar' => '', 'anthem_title' => '', 'anthem_artist' => '', 'anthem_cover' => '', 'visibility' => 'amigos', 'ranked' => '1'], ...$changes];
    }

    public function test_social_is_only_for_people_with_an_account(): void
    {
        $this->person('hugo');
        auth()->logout();

        foreach (['/social', '/social/mundo', '/social/perfil', '/u/hugo', '/u/hugo/2026-01'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_the_world_is_sorted_by_complete_tops_and_ties_share_the_place(): void
    {
        $this->person('uno', 1);
        $this->person('dos', 3);
        $this->person('tres', 5);
        $this->person('cuatro', 3);
        $this->person('cinco', 2);
        $this->ranking($this->user);
        // Ni un top a medias ni uno a medida suman.
        $this->user->rankings()->create(['year' => 2026, 'month' => 3])->replaceSongs(array_slice($this->fiveSongs(), 0, 4));
        $this->custom($this->user);

        $page = $this->get('/social/mundo')->assertOk()->assertSeeInOrder(['Tres', 'Dos', 'Cuatro', 'Cinco', '@marta', 'Uno']);
        $this->assertSame([1, 2, 2, 4, 5, 5], $page->viewData('people')->pluck('place')->map(fn ($place) => (int) $place)->all());
        $this->assertSame([5, 1], [$page->viewData('place'), $page->viewData('tops')]);
    }

    public function test_who_does_not_want_to_be_ranked_is_not_in_the_world(): void
    {
        $this->person('oculta', 9, ranked: false);
        $this->user->update(['ranked' => false]);
        $this->ranking($this->user);

        $this->get('/social/mundo')->assertOk()->assertDontSee('Oculta')->assertSee('Salir en Mundo');
        $this->post('/social/mundo')->assertRedirect('/social/mundo');
        $this->assertTrue($this->user->refresh()->ranked);
        $this->assertSame(1, $this->get('/social/mundo')->viewData('place'));
    }

    public function test_accounts_from_before_social_do_not_appear_until_they_ask(): void
    {
        $migration = require database_path('migrations/2026_12_28_000000_create_social_tables.php');
        $migration->down();
        DB::table('users')->where('id', $this->user->id)->update(['name' => 'De antes']);
        $migration->up();

        $this->assertFalse($this->user->refresh()->ranked);
        $this->assertSame('amigos', $this->user->visibility);
        $this->assertTrue(User::factory()->create()->refresh()->ranked);
    }

    public function test_a_public_profile_shows_its_tops_but_not_its_reviews(): void
    {
        $hugo = $this->person('hugo');
        $hugo->rankings()->sole()->update(['winner_position' => 2, 'dedication' => 'Para mi hermana']);

        $this->get('/u/hugo')->assertOk()->assertSee('Canción 1');
        $this->get('/u/hugo/2026-01')->assertOk()->assertSee('Canción 5')->assertDontSee('Reseña 1')->assertDontSee('Para mi hermana');

        $hugo->update(['shows_reviews' => true]);
        $this->get('/u/hugo/2026-01')->assertSee('Reseña 1')->assertSee('Para mi hermana');
    }

    public function test_a_closed_profile_shows_nothing_of_what_is_inside(): void
    {
        foreach (['amigos', 'nadie'] as $visibility) {
            $hugo = $this->person("hugo$visibility", visibility: $visibility);
            $hugo->update(['bio' => 'Mi texto', 'anthem' => ['title' => 'Mi himno', 'artist' => 'Alguien', 'cover' => null]]);
            $this->custom($hugo, 'Mi lista');

            $this->get("/u/$hugo->username")->assertOk()->assertSee('Este perfil es privado')
                ->assertDontSee('Canción 1')->assertDontSee('Mi texto')->assertDontSee('Mi himno')->assertDontSee('Mi lista');
            $this->get("/u/$hugo->username/2026-01")->assertNotFound();
            $this->get("/u/$hugo->username/lista-1")->assertNotFound();
            $this->get('/social/mundo')->assertDontSee('Canción 1');
        }
    }

    public function test_friends_can_enter_unless_nobody_can(): void
    {
        $this->befriend($hugo = $this->person('hugo', visibility: 'amigos'));

        $this->get('/u/hugo/2026-01')->assertOk();
        $this->get('/social')->assertOk()->assertSee('Hugo');

        $hugo->update(['visibility' => 'nadie']);
        $this->get('/u/hugo/2026-01')->assertNotFound();
    }

    public function test_a_request_does_not_open_the_profile_until_it_is_accepted(): void
    {
        $hugo = $this->person('hugo', visibility: 'amigos');

        $this->from('/social')->post('/social/amigos', ['username' => ' @Hugo '])->assertRedirect('/social')->assertSessionHasNoErrors();
        $this->get('/u/hugo/2026-01')->assertNotFound();
        // Quien la envía no puede aceptarla.
        $this->put('/social/amigos/hugo')->assertNotFound();

        $this->actingAs($hugo)->get('/social')->assertSee('Marta');
        $this->put('/social/amigos/marta')->assertRedirect();
        $this->actingAs($this->user)->get('/u/hugo/2026-01')->assertOk();

        $this->delete('/social/amigos/hugo')->assertRedirect();
        $this->get('/u/hugo/2026-01')->assertNotFound();
    }

    public function test_asking_each_other_makes_you_friends(): void
    {
        $hugo = $this->person('hugo');
        $this->actingAs($hugo)->post('/social/amigos', ['username' => 'marta']);
        $this->actingAs($this->user)->post('/social/amigos', ['username' => 'hugo'])->assertSessionHasNoErrors();

        $this->assertNotNull(Friendship::query()->sole()->accepted_at);
    }

    public function test_you_cannot_befriend_yourself_or_nobody(): void
    {
        foreach (['marta', 'noexiste', ''] as $username) {
            $this->post('/social/amigos', ['username' => $username])->assertSessionHasErrors('username');
        }

        $this->assertSame(0, Friendship::query()->count());
    }

    public function test_the_profile_can_be_edited(): void
    {
        $this->put('/social/perfil', $this->profile(['bio' => "Una\nbio", 'anthem_title' => 'Rumble', 'anthem_artist' => 'Skrillex', 'visibility' => 'todos', 'shows_reviews' => '1']))
            ->assertRedirect('/social/perfil')->assertSessionHasNoErrors();

        $this->user->refresh();
        $this->assertSame(['Una bio', 'todos', true, true, 'Rumble'], [$this->user->bio, $this->user->visibility, $this->user->ranked, $this->user->shows_reviews, $this->user->anthem['title']]);
        $this->get('/social/perfil')->assertOk()->assertSee('Una bio')->assertSee('Rumble');

        $this->put('/social/perfil', $this->profile(['bio' => str_repeat('a', 161), 'visibility' => 'cualquiera', 'anthem_title' => 'Sin artista']))
            ->assertSessionHasErrors(['bio', 'visibility', 'anthem_artist']);
    }

    public function test_the_photo_is_your_own_and_is_seen_by_people_with_an_account(): void
    {
        $image = base64_decode(OwnCoverTest::JPEG);
        $upload = fn () => $this->call('POST', '/portadas', server: ['CONTENT_TYPE' => 'image/jpeg', 'HTTP_ACCEPT' => 'application/json'], content: $image)->assertCreated()->json('cover');
        [$photo, $other] = [$upload(), $upload()];
        $this->put('/social/perfil', $this->profile(['avatar' => $photo]))->assertSessionHasNoErrors();

        $hugo = $this->person('hugo');
        $this->actingAs($hugo)->get("/portadas/$photo")->assertOk();
        // Otra foto que subió y no enseña sigue siendo solo suya.
        $this->get("/portadas/$other")->assertNotFound();
        $this->put('/social/perfil', $this->profile(['avatar' => $photo]))->assertSessionHasErrors('avatar');
    }

    public function test_own_covers_follow_the_top_they_are_in(): void
    {
        $cover = $this->user->ownCovers()->create(['image' => OwnCoverTest::JPEG])->id;
        $songs = $this->fiveSongs();
        $songs[0]['cover'] = $cover;
        $this->user->rankings()->create(['year' => 2026, 'month' => 0])->replaceSongs($songs);
        $hugo = $this->person('hugo');

        $this->actingAs($hugo)->get("/portadas/$cover")->assertNotFound();
        $this->user->update(['visibility' => 'todos']);
        $this->get("/portadas/$cover")->assertOk();
    }

    public function test_up_to_three_tops_can_be_pinned(): void
    {
        foreach ([1, 2, 3, 4] as $month) {
            $this->ranking($this->user, 2026, $month);
            $this->put("/social/fijados/2026-0$month")->assertRedirect('/social/perfil');
        }

        $this->assertSame([1, 2, 3], $this->user->rankings()->whereNotNull('pinned_at')->orderBy('month')->pluck('month')->all());

        $this->put('/social/fijados/2026-01');
        $this->put('/social/fijados/2026-04');
        $this->assertSame([2, 3, 4], $this->user->rankings()->whereNotNull('pinned_at')->orderBy('month')->pluck('month')->all());
    }

    public function test_a_top_that_loses_songs_is_no_longer_pinned(): void
    {
        $ranking = $this->ranking($this->user);
        $this->put('/social/fijados/2026');
        $ranking->refresh()->replaceSongs(array_slice($this->fiveSongs(), 0, 2));

        $this->assertNull($ranking->refresh()->pinned_at);
        $this->put('/social/fijados/2026')->assertNotFound();
    }

    public function test_a_custom_top_can_be_made_edited_and_deleted(): void
    {
        $this->post('/social/tops', ['title' => '', 'songs' => $this->fiveSongs()])->assertSessionHasErrors('title');
        $this->post('/social/tops', ['title' => 'Para conducir', 'songs' => $this->fiveSongs()])->assertRedirect('/social/perfil');
        $this->get('/social/perfil')->assertSee('Para conducir');
        $this->get('/social/tops/lista-1/historia')->assertOk()->assertSee('Para conducir');

        $this->put('/social/tops/lista-1', ['title' => 'De noche', 'songs' => $this->fiveSongs()])->assertRedirect('/social/perfil');
        $this->assertSame('De noche', $this->user->customTops()->sole()->title);
        // No se mezcla con los del calendario.
        $this->assertSame(0, $this->user->rankings()->count());

        $this->actingAs($this->person('hugo'))->get('/social/tops/lista-1')->assertNotFound();
        $this->actingAs($this->user)->delete('/social/tops/lista-1')->assertRedirect('/social/perfil');
        $this->assertSame(0, $this->user->customTops()->count());
    }

    public function test_there_is_a_limit_of_custom_tops(): void
    {
        foreach (range(1, Ranking::MAX_CUSTOM) as $number) {
            $this->post('/social/tops', ['title' => "Lista $number", 'songs' => $this->fiveSongs()]);
        }

        $this->post('/social/tops', ['title' => 'Una más', 'songs' => $this->fiveSongs()])->assertRedirect('/social/perfil');
        $this->assertSame(Ranking::MAX_CUSTOM, $this->user->customTops()->count());
    }

    public function test_what_people_write_is_escaped(): void
    {
        $hugo = $this->person('hugo');
        $hugo->update(['name' => '<script>alert(1)</script>', 'bio' => '"><img src=x>']);
        $this->custom($hugo, '</canvas><b>hola');

        foreach (['/u/hugo', '/social/mundo', '/u/hugo/lista-1'] as $path) {
            $this->get($path)->assertOk()->assertDontSee('<script>alert(1)', false)->assertDontSee('<img src=x>', false)->assertDontSee('</canvas><b>hola', false);
        }
    }

    public function test_deleting_the_account_takes_its_social_life_with_it(): void
    {
        $this->befriend($this->person('hugo'));
        $this->custom($this->user);
        $this->user->delete();

        $this->assertSame(0, Friendship::query()->count());
        $this->assertSame(0, Ranking::query()->where('user_id', $this->user->id)->count());
    }
}
