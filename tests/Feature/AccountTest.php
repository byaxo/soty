<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AccountTest extends TestCase
{
    private const PASSWORD = 'una frase bien larga';

    private function signUp(array $changes = [])
    {
        return $this->post('/register', $changes + [
            'name' => 'Ale',
            'email' => 'Ale@Example.com',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'timezone' => 'America/Bogota',
            'terms' => '1',
        ]);
    }

    public function test_registration_leads_to_the_panel(): void
    {
        $this->signUp()->assertRedirect('/panel');

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('ale@example.com', $user->email);
        $this->assertSame('America/Bogota', $user->timezone);
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertStringStartsWith('$argon2id$', $user->password);
    }

    public function test_registration_rejects_bad_data(): void
    {
        $this->signUp(['terms' => null])->assertSessionHasErrors('terms');
        $this->signUp(['password' => 'corta', 'password_confirmation' => 'corta'])->assertSessionHasErrors('password');
        $this->signUp(['email' => 'nada'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->signUp(['timezone' => 'Marte/Base'])->assertRedirect('/panel');
        $this->assertSame('Europe/Madrid', User::sole()->timezone);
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

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/panel');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($before, session()->getId());

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_login_is_blocked_after_five_failures(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $_) {
            $this->post('/login', ['email' => $user->email, 'password' => 'mal'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_login_is_also_limited_per_ip_when_changing_email(): void
    {
        foreach (range(1, 20) as $i) {
            $this->post('/login', ['email' => "a$i@example.com", 'password' => 'mal'])->assertRedirect();
        }
        $this->post('/login', ['email' => 'otro@example.com', 'password' => 'mal'])->assertTooManyRequests();
    }

    public function test_password_reset_does_not_reveal_which_emails_exist(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email]);
        $status = session('status');
        $unknown = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'nadie@example.com']);

        $this->assertSame($status, session('status'));
        $this->assertSame($known->headers->get('Location'), $unknown->headers->get('Location'));
        $unknown->assertSessionHasNoErrors();
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_can_be_reset_once(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email]);
        $token = Notification::sent($user, ResetPassword::class)->sole()->token;
        $data = ['token' => $token, 'email' => $user->email, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD];

        $this->get("/reset-password/$token?email={$user->email}")->assertOk();
        $this->post('/reset-password', $data)->assertRedirect('/login');
        $this->assertTrue(Hash::check(self::PASSWORD, $user->fresh()->password));
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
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
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $this->get('/panel')->assertRedirect('/login');
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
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

        $this->assertSame($user->email, $data['cuenta']['correo']);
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
