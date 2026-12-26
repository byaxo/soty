<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    public function test_public_pages_load_with_security_headers(): void
    {
        foreach (['/', '/crear', '/login', '/register', '/recuperar', '/terminos', '/seguridad', '/app'] as $url) {
            $response = $this->get($url)->assertOk()
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('X-Content-Type-Options', 'nosniff');

            $policy = $response->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("script-src 'self';", $policy);
            $this->assertStringContainsString("frame-ancestors 'none'", $policy);
            $this->assertStringNotContainsString('unsafe', $policy);
        }
    }

    public function test_pages_have_no_inline_code_that_the_policy_would_block(): void
    {
        foreach (['/', '/crear', '/login', '/register', '/terminos', '/seguridad', '/app', '/no-existe'] as $url) {
            $html = $this->get($url)->getContent();
            $this->assertDoesNotMatchRegularExpression('/<style|<script(?![^>]*\bsrc=)|\sstyle=|\son[a-z]+=/i', $html, $url);
        }
    }

    public function test_error_pages_also_have_security_headers(): void
    {
        $this->get('/no-existe')->assertNotFound()->assertSee('Esta página no existe')
            ->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_hsts_is_sent_over_https_only(): void
    {
        $this->get('https://soty.example/')->assertHeader('Strict-Transport-Security');
        $this->get('http://soty.example/')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_the_top_5_can_be_made_without_an_account(): void
    {
        $this->at('2026-12-15 12:00');

        $this->get('/')->assertSee(route('create'));
        $this->get('/crear')->assertOk()->assertSee('Tu top 5 de 2026')->assertSee('No hace falta cuenta');
        $this->assertDatabaseCount('rankings', 0);

        // Con cuenta, el mismo recorrido se hace en el panel, donde se guarda.
        $this->actingAs(User::factory()->create());
        $this->get('/crear')->assertRedirect('/panel');
        $this->get('/')->assertSee(route('rankings.edit', 2026));
    }

    public function test_the_android_app_is_offered_only_once_it_has_been_created(): void
    {
        config(['soty.apk' => $apk = tempnam(sys_get_temp_dir(), 'apk').'-no']);
        $this->get('/app')->assertOk()->assertDontSee('Descargar la app')->assertSee('Añadir a pantalla de inicio');
        $this->get('/app/soty.apk')->assertNotFound();
        $this->get('/crear')->assertDontSee('data-app-offer', false);

        file_put_contents($apk, 'app');
        $this->get('/app')->assertSee(route('app.download'));
        $this->get('/crear')->assertSee('data-app-offer', false);
        $this->get('/app/soty.apk')->assertOk()->assertDownload('soty.apk')
            ->assertHeader('Content-Type', 'application/vnd.android.package-archive')
            ->assertHeader('Cache-Control', 'private');
        unlink($apk);
    }

    public function test_the_story_button_carries_the_meta_app_id(): void
    {
        config(['soty.instagram' => '123456789012345']);
        $this->get('/crear')->assertSee('data-post="123456789012345"', false)->assertSee('Subir a story');
    }

    public function test_it_can_be_installed_from_the_browser(): void
    {
        $response = $this->get('/')->assertSee('/manifest.webmanifest');
        $this->assertStringContainsString("manifest-src 'self'", $response->headers->get('Content-Security-Policy'));
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($manifest['icons'] as $icon) {
            [$width, $height] = getimagesize(public_path($icon['src']));
            $this->assertSame($icon['sizes'], "{$width}x{$height}");
        }
    }

    public function test_private_pages_are_never_cached(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/panel');

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
