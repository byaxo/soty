<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RankingTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->at('2026-12-15 12:00');
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_panel_requires_login(): void
    {
        auth()->logout();

        foreach (['/panel', '/panel/2026', '/panel/2026/favorita', '/panel/2026/historias', '/cuenta'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->put('/panel/2026', ['songs' => $this->fiveSongs()])->assertRedirect('/login');
    }

    public function test_full_yearly_flow(): void
    {
        $this->get('/panel')->assertOk()->assertSee('Crear top 5');
        $this->get('/panel/2026')->assertOk();

        $this->put('/panel/2026', ['songs' => $this->fiveSongs()])->assertRedirect('/panel/2026/favorita');
        $this->get('/panel/2026/favorita')->assertOk()->assertSee('Canción 3');

        $this->put('/panel/2026/favorita', ['winner_position' => 3, 'dedication' => 'Para el verano'])
            ->assertRedirect('/panel/2026/historias');
        $this->get('/panel/2026/historias')->assertOk()->assertSee('Para el verano');
        $this->get('/panel')->assertOk()->assertSee('Ver historias')->assertSee('Canción 3')->assertDontSee('Anteriores');
    }

    public function test_a_partial_top_can_be_saved_but_has_no_winner_or_stories(): void
    {
        $songs = [$this->fiveSongs()[0], ['title' => '', 'artist' => '', 'review' => ''], $this->fiveSongs()[1]];

        $this->put('/panel/2026', ['songs' => $songs])->assertRedirect('/panel/2026');
        $this->assertSame([1, 2], $this->user->rankings()->first()->songs->pluck('position')->all());

        $this->get('/panel/2026/favorita')->assertRedirect('/panel/2026');
        $this->get('/panel/2026/historias')->assertRedirect('/panel/2026');
        $this->put('/panel/2026/favorita', ['winner_position' => 1])->assertNotFound();
    }

    public function test_the_winner_follows_its_song_when_reordered(): void
    {
        $this->ranking($this->user)->update(['winner_position' => 3, 'dedication' => 'Mía']);

        $songs = array_map(fn ($song, $i) => $song + ['was' => $i + 1], $this->fiveSongs(), range(0, 4));
        $this->put('/panel/2026', ['songs' => [$songs[2], $songs[0], $songs[1], $songs[3], $songs[4]]]);

        $ranking = $this->user->rankings()->first();
        $this->assertSame('Canción 3', $ranking->winner()->title);
        $this->assertSame(1, $ranking->winner_position);
        $this->assertSame('Mía', $ranking->dedication);
    }

    public function test_the_winner_is_cleared_when_its_song_is_removed(): void
    {
        $this->ranking($this->user)->update(['winner_position' => 5, 'dedication' => 'Mía']);

        $songs = array_map(fn ($song, $i) => $song + ['was' => $i + 1], $this->fiveSongs(), range(0, 4));
        $songs[4] = ['title' => 'Otra', 'artist' => 'Distinta', 'was' => ''];
        $this->put('/panel/2026', ['songs' => $songs])->assertRedirect();

        $ranking = $this->user->rankings()->first();
        $this->assertNull($ranking->winner_position);
        $this->assertNull($ranking->dedication);
    }

    public function test_january_opens_with_the_year(): void
    {
        $this->at('2026-12-30 23:59');
        $this->get('/panel/calendario/2027')->assertNotFound();
        $this->get('/panel/2027-01')->assertNotFound();

        $this->at('2026-12-31 00:00');
        $this->get('/panel/calendario')->assertOk()->assertSee('Calendario de 2026')->assertSee('2027');
        $this->get('/panel/calendario/2027')->assertOk()->assertSee('Se abre el 1 de enero')->assertDontSee('Crear top 5');
        $this->get('/panel/2027-01')->assertOk()->assertSee('Se abre el 1 de enero de 2027');
        $this->put('/panel/2027-01', ['songs' => $this->fiveSongs()])->assertForbidden();
        $this->put('/panel/2027', ['songs' => $this->fiveSongs()])->assertForbidden();

        $this->at('2027-01-01 00:00');
        $this->get('/panel/calendario')->assertOk()->assertSee('Calendario de 2027')->assertSee('Crear top 5')->assertSee('Se abre el 1 de febrero');
        $this->put('/panel/2027-01', ['songs' => $this->fiveSongs()])->assertRedirect('/panel/2027-01/favorita');
        $this->put('/panel/2027-02', ['songs' => $this->fiveSongs()])->assertForbidden();
    }

    public function test_the_calendar_fills_in_past_years(): void
    {
        $this->put('/panel/2023-12', ['songs' => $this->fiveSongs()])->assertRedirect('/panel/2023-12/favorita');
        $this->put('/panel/2023-12/favorita', ['winner_position' => 4])->assertRedirect('/panel/2023-12/historias');
        $this->put('/panel/2023', ['songs' => $this->fiveSongs()])->assertRedirect('/panel/2023/favorita');
        $this->put('/panel/2023-05', ['songs' => array_slice($this->fiveSongs(), 0, 2)])->assertRedirect('/panel/2023-05');

        $this->get('/panel/calendario/2023')->assertOk()->assertSee('Llevas 1 mes de 12')
            ->assertSeeInOrder(['Mayo', '2 de 5 canciones', 'Diciembre', 'Canción 4', '2023', 'Elige la favorita']);
        $this->get('/panel/calendario/2024')->assertOk()->assertSee('Todavía no has hecho ningún mes')->assertDontSee('Canción 4');
        foreach (['2022', '2028', '20', 'hola'] as $year) {
            $this->get("/panel/calendario/$year")->assertNotFound();
        }

        $this->actingAs(User::factory()->create());
        $this->get('/panel/calendario/2023')->assertOk()->assertDontSee('Canción 4')->assertDontSee('2 de 5');
    }

    public function test_opening_uses_the_timezone_of_each_account(): void
    {
        // En Madrid ya es 2027; en Ciudad de México sigue siendo 31 de diciembre.
        $this->at('2027-01-01 03:00');
        $this->put('/panel/2027-01', ['songs' => $this->fiveSongs()])->assertRedirect('/panel/2027-01/favorita');

        $this->actingAs(User::factory()->create(['timezone' => 'America/Mexico_City']));
        $this->put('/panel/2027-01', ['songs' => $this->fiveSongs()])->assertForbidden();
    }

    public function test_only_the_periods_of_the_calendar_exist(): void
    {
        foreach (['2022', '2027', '2022-12', '2027-01', 'hola'] as $period) {
            $this->get("/panel/$period")->assertNotFound();
            $this->put("/panel/$period", ['songs' => $this->fiveSongs()])->assertNotFound();
        }

        $this->get('/panel/2025')->assertOk();
        $this->ranking($this->user, 2025);
        $this->get('/panel')->assertSee('Anteriores');
    }

    public function test_every_top_stays_in_the_panel_of_its_owner(): void
    {
        $this->user->update(['name' => 'Marta']);
        foreach (['2025-11-30' => '2025-11', '2025-12-15' => '2025', '2026-10-31' => '2026-10', '2026-11-30' => '2026-11'] as $day => $period) {
            $this->at("$day 12:00");
            $this->put("/panel/$period", ['songs' => array_map(fn ($song) => [...$song, 'title' => "{$song['title']} de $period"], $this->fiveSongs())])->assertRedirect("/panel/$period/favorita");
            $this->put("/panel/$period/favorita", ['winner_position' => 2, 'dedication' => "Lo de $period"]);
        }

        $this->at('2027-02-10 12:00');
        $this->get('/panel')->assertOk()->assertSee('Los tops de Marta')->assertSeeInOrder([
            'Anteriores', '2026', 'Noviembre', 'Canción 2 de 2026-11', 'Octubre', 'Canción 2 de 2026-10',
            'Todo el año', 'Canción 2 de 2025', 'Noviembre', 'Canción 2 de 2025-11',
        ]);
        $this->get('/panel/2026-10')->assertOk()->assertSee('Canción 5 de 2026-10');
        $this->get('/panel/2026-10/historias')->assertOk()->assertSee('Lo de 2026-10');

        $this->actingAs(User::factory()->create());
        $this->get('/panel')->assertDontSee('Anteriores')->assertDontSee('Canción 2');
    }

    public function test_nobody_can_see_or_change_the_ranking_of_someone_else(): void
    {
        $ranking = $this->ranking($this->user, 2025);
        $this->ranking($this->user);

        $this->actingAs(User::factory()->create());
        $this->get('/panel/2025')->assertOk()->assertDontSee('Canción 1');
        $this->get('/panel/2025/historias')->assertRedirect('/panel/2025');
        $this->get('/panel/2026')->assertOk()->assertDontSee('Canción 1');
        $this->put('/panel/2025', ['songs' => [['title' => 'X', 'artist' => 'Y']]])->assertRedirect();
        $this->put('/panel/2026', ['songs' => [['title' => 'X', 'artist' => 'Y']]])->assertRedirect();

        $this->assertSame('Canción 1', $ranking->fresh()->songs->first()->title);
        $this->assertSame('Canción 1', $this->user->rankings()->where('year', 2026)->first()->songs->first()->title);
    }

    public function test_rejects_invalid_songs(): void
    {
        $six = [...$this->fiveSongs(), ['title' => 'Seis', 'artist' => 'Seis']];

        foreach ([
            'songs' => $six,
            'songs.0.artist' => [['title' => 'Sin artista']],
            'songs.0.title' => [['title' => str_repeat('a', 121), 'artist' => 'A']],
            'songs.0.review' => [['title' => 'A', 'artist' => 'A', 'review' => str_repeat('a', 501)]],
            'songs.0' => [['title' => 'A', 'artist' => 'A', 'ranking_id' => 99]],
        ] as $error => $songs) {
            $this->put('/panel/2026', ['songs' => $songs])->assertSessionHasErrors($error);
        }
        $this->assertDatabaseEmpty('songs');
    }

    public function test_malformed_input_does_not_break_the_form(): void
    {
        $this->from('/panel/2026')->followingRedirects()
            ->put('/panel/2026', ['songs' => [['title' => ['x'], 'artist' => ['y' => 'z']]]])->assertOk();
        $this->from('/panel/2026')->followingRedirects()->put('/panel/2026', ['songs' => 'texto'])->assertOk();
    }

    public function test_the_winner_must_be_one_of_the_five(): void
    {
        $this->ranking($this->user);

        $this->put('/panel/2026/favorita', ['winner_position' => 6])->assertSessionHasErrors('winner_position');
        $this->put('/panel/2026/favorita', [])->assertSessionHasErrors('winner_position');
        $this->put('/panel/2026/favorita', ['winner_position' => 1, 'dedication' => str_repeat('a', 141)])->assertSessionHasErrors('dedication');
    }

    public function test_reviews_and_dedications_are_encrypted_at_rest(): void
    {
        $this->ranking($this->user)->update(['winner_position' => 1, 'dedication' => 'Secreta']);

        $this->assertStringNotContainsString('Reseña', DB::table('songs')->value('review'));
        $this->assertStringNotContainsString('Secreta', DB::table('rankings')->value('dedication'));
        $this->assertSame('Secreta', $this->user->rankings()->first()->dedication);
    }

    public function test_what_people_write_is_escaped(): void
    {
        $attack = '"><script>alert(1)</script>';
        $songs = $this->fiveSongs();
        $songs[0] = ['title' => $attack, 'artist' => $attack, 'review' => "</textarea>$attack"];
        $this->put('/panel/2026', ['songs' => $songs]);
        $this->put('/panel/2026/favorita', ['winner_position' => 1, 'dedication' => $attack]);

        foreach (['/panel', '/panel/2026', '/panel/2026/favorita', '/panel/2026/historias'] as $url) {
            $this->assertStringNotContainsString('<script>alert', $this->get($url)->assertOk()->getContent(), $url);
        }
    }
}
