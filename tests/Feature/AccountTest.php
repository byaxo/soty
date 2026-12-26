<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AccountTest extends TestCase
{
    private const PASSWORD = 'una frase bien larga';

    private function signUp(array $changes = [])
    {
        return $this->post('/register', $changes + [
            'username' => 'Ale.Monte',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'timezone' => 'America/Bogota',
            'terms' => '1',
        ]);
    }

    public function test_registration_leads_to_the_panel(): void
    {
        $this->signUp()->assertRedirect('/codigo');

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('ale.monte', $user->username);
        $this->assertSame('ale.monte', $user->name);
        $this->assertSame('America/Bogota', $user->timezone);
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertStringStartsWith('$argon2id$', $user->password);
    }

    public function test_registration_rejects_bad_data(): void
    {
        $this->signUp(['terms' => null])->assertSessionHasErrors('terms');
        $this->signUp(['password' => 'corta', 'password_confirmation' => 'corta'])->assertSessionHasErrors('password');
        foreach (['ab', 'con espacio', 'ñandú', '<b>', str_repeat('a', 31)] as $bad) {
            $this->signUp(['username' => $bad])->assertSessionHasErrors('username');
        }
        User::factory()->create(['username' => 'cogido']);
        $this->signUp(['username' => 'COGIDO'])->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->signUp(['timezone' => 'Marte/Base'])->assertRedirect('/codigo');
        $this->assertSame('Europe/Madrid', User::firstWhere('username', 'ale.monte')->timezone);
    }

    public function test_leaked_passwords_are_rejected_without_sending_them(): void
    {
        $hash = strtoupper(sha1(self::PASSWORD));
        Http::swap(new Factory);
        Http::fake(['*' => Http::response(substr($hash, 5).':42')]);

        $this->signUp()->assertSessionHasErrors('password');
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/range/'.substr($hash, 0, 5)));
    }

    public function test_login_leads_to_the_panel_and_renews_the_session(): void
    {
        $user = User::factory()->create();
        $this->get('/login');
        $before = session()->getId();

        $this->post('/login', ['username' => $user->username, 'password' => 'password'])->assertRedirect('/panel');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($before, session()->getId());

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_login_is_blocked_after_five_failures(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $_) {
            $this->post('/login', ['username' => $user->username, 'password' => 'mal'])->assertSessionHasErrors('username');
        }
        $this->post('/login', ['username' => $user->username, 'password' => 'password'])->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_login_is_also_limited_per_ip_when_changing_username(): void
    {
        foreach (range(1, 20) as $i) {
            $this->post('/login', ['username' => "persona$i", 'password' => 'mal'])->assertRedirect();
        }
        $this->post('/login', ['username' => 'otra', 'password' => 'mal'])->assertTooManyRequests();
    }

    /** Crea la cuenta y devuelve el código que se enseña una sola vez. */
    private function codeAfterSignUp(): string
    {
        $this->signUp();
        preg_match('/id="code"[^>]*>([0-9A-Z-]{23})</', $this->get('/codigo')->assertOk()->getContent(), $found);

        return $found[1];
    }

    public function test_the_recovery_code_is_shown_until_it_is_saved_and_only_its_hash_is_kept(): void
    {
        $code = $this->codeAfterSignUp();
        $this->assertMatchesRegularExpression('/^([0-9A-HJKMNP-TV-Z]{5}-){3}[0-9A-HJKMNP-TV-Z]{5}$/', $code);
        $this->assertStringStartsWith('$argon2id$', User::sole()->recovery_code);

        $this->assertStringContainsString('no-store', $this->get('/codigo')->headers->get('Cache-Control'));
        $this->post('/codigo')->assertRedirect('/panel');
        $this->get('/codigo')->assertRedirect('/panel');
    }

    public function test_the_code_recovers_the_account_once_and_closes_its_sessions(): void
    {
        $code = $this->codeAfterSignUp();
        $this->post('/logout');
        $user = User::sole();
        DB::table('sessions')->insert(['id' => 'otra', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $data = ['username' => 'ALE.monte', 'recovery_code' => strtolower(str_replace('-', ' ', $code)), 'password' => 'otra frase bien larga', 'password_confirmation' => 'otra frase bien larga'];

        $this->get('/recuperar')->assertOk();
        $this->post('/recuperar', ['password' => 'corta', 'password_confirmation' => 'corta'] + $data)->assertSessionHasErrors('password');
        $this->post('/recuperar', $data)->assertRedirect('/codigo');
        $this->assertGuest();
        $this->assertTrue(Hash::check('otra frase bien larga', $user->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'otra']);

        // El código usado ya no sirve, y se enseña uno nuevo.
        $this->get('/codigo')->assertOk()->assertDontSee($code);
        $this->post('/recuperar', $data)->assertSessionHasErrors('recovery_code');
    }

    public function test_recovery_does_not_reveal_which_accounts_exist(): void
    {
        User::factory()->create(['username' => 'existe', 'recovery_code' => Hash::make('A')]);
        User::factory()->create(['username' => 'sincodigo']);
        $data = ['recovery_code' => 'B', 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD];

        foreach (['existe', 'sincodigo', 'nadie'] as $username) {
            $this->post('/recuperar', ['username' => $username] + $data)
                ->assertSessionHasErrors(['recovery_code' => 'El usuario o el código no coinciden.']);
        }
    }

    public function test_recovery_does_not_skip_the_second_step(): void
    {
        $code = $this->codeAfterSignUp();
        User::sole()->forceFill(['two_factor_secret' => encrypt('ABCDEFGHIJKLMNOP'), 'two_factor_confirmed_at' => now()])->save();
        $this->post('/logout');

        $this->post('/recuperar', ['username' => 'ale.monte', 'recovery_code' => $code, 'password' => 'otra frase bien larga', 'password_confirmation' => 'otra frase bien larga']);
        $this->post('/login', ['username' => 'ale.monte', 'password' => 'otra frase bien larga'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
    }

    public function test_a_new_code_asks_for_the_password_and_replaces_the_old_one(): void
    {
        $user = User::factory()->create(['recovery_code' => 'antigua']);
        $this->actingAs($user)->post('/cuenta/codigo')->assertRedirect('/user/confirm-password');
        $this->post('/user/confirm-password', ['password' => 'password']);

        $this->get('/cuenta/codigo')->assertOk();
        $this->post('/cuenta/codigo')->assertRedirect('/codigo');
        $this->assertNotSame('antigua', $user->fresh()->recovery_code);
    }

    public function test_changing_the_password_requires_the_current_one_and_closes_other_sessions(): void
    {
        $user = User::factory()->create();
        $new = ['password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD];

        $this->actingAs($user)->put('/user/password', ['current_password' => 'mal'] + $new)
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->get('/panel')->assertOk();
        $otherDevice = session()->all();
        $this->put('/user/password', ['current_password' => 'password'] + $new)->assertSessionHasNoErrors();
        $this->get('/panel')->assertOk();

        auth()->forgetGuards();
        $this->withSession($otherDevice)->get('/panel')->assertRedirect('/login');
    }

    public function test_two_factor_flow(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/cuenta/segundo-paso')->assertRedirect('/user/confirm-password');
        $this->post('/user/confirm-password', ['password' => 'password'])->assertRedirect('/cuenta/segundo-paso');

        $this->get('/cuenta/segundo-paso')->assertOk()->assertSee('Empezar');
        $this->post('/user/two-factor-authentication');
        $this->get('/cuenta/segundo-paso')->assertOk()->assertSee('<svg', false);

        $code = fn () => app(Google2FA::class)->getCurrentOtp(decrypt($user->fresh()->two_factor_secret));
        $this->from('/cuenta/segundo-paso')->post('/user/confirmed-two-factor-authentication', ['code' => '000000'])
            ->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', 'code');
        $this->from('/cuenta/segundo-paso')->followingRedirects()
            ->post('/user/confirmed-two-factor-authentication', ['code' => $code()])
            ->assertSee($user->fresh()->recoveryCodes()[0]);
        $this->get('/cuenta/segundo-paso')->assertDontSee($user->fresh()->recoveryCodes()[0]);

        $this->post('/logout');
        $this->travel(2)->minutes();
        $this->post('/login', ['username' => $user->username, 'password' => 'password'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $this->get('/panel')->assertRedirect('/login');
        $this->post('/login', ['username' => $user->username, 'password' => 'password']);
        $this->get('/two-factor-challenge')->assertOk();
        $this->post('/two-factor-challenge', ['recovery_code' => $user->fresh()->recoveryCodes()[0]])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_other_sessions_can_be_closed(): void
    {
        $user = User::factory()->create();
        DB::table('sessions')->insert(['id' => 'otra', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($user)->delete('/cuenta/sesiones', ['password' => 'mal'])->assertSessionHasErrorsIn('sessions', 'password');
        $this->assertDatabaseHas('sessions', ['id' => 'otra']);

        $this->delete('/cuenta/sesiones', ['password' => 'password'])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('sessions', ['id' => 'otra']);
    }

    public function test_profile_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/cuenta')->assertOk();
        $this->put('/cuenta', ['name' => 'Nuevo', 'timezone' => 'Asia/Tokyo'])->assertSessionHasNoErrors();
        $this->put('/cuenta', ['name' => 'Nuevo', 'timezone' => 'Marte/Base'])->assertSessionHasErrors('timezone');
        $this->assertSame('Asia/Tokyo', $user->fresh()->timezone);
    }

    public function test_export_asks_for_the_password_and_contains_only_own_data(): void
    {
        $user = User::factory()->create();
        $this->ranking($user);
        $other = User::factory()->create();
        $this->ranking($other);

        $this->actingAs($user)->get('/cuenta/mis-datos')->assertRedirect('/user/confirm-password');
        $this->post('/user/confirm-password', ['password' => 'password']);
        $data = json_decode($this->get('/cuenta/mis-datos')->assertOk()->streamedContent(), true);

        $this->assertSame($user->username, $data['cuenta']['usuario']);
        $this->assertCount(1, $data['rankings']);
        $this->assertSame('Reseña 1', $data['rankings'][0]['canciones'][0]['resena']);
    }

    public function test_deleting_the_account_removes_everything(): void
    {
        $user = User::factory()->create();
        $this->ranking($user);
        $other = User::factory()->create();
        $this->ranking($other);

        $this->actingAs($user)->delete('/cuenta', ['password' => 'mal'])->assertSessionHasErrorsIn('deletion', 'password');
        $this->assertModelExists($user);

        $this->delete('/cuenta', ['password' => 'password'])->assertRedirect('/');
        $this->assertGuest();
        $this->assertSame([$other->id], User::pluck('id')->all());
        $this->assertDatabaseCount('rankings', 1);
        $this->assertDatabaseCount('songs', 5);
    }
}
