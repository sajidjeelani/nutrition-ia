<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Tests\TestCase;

class LoginPageTest extends TestCase
{
    public function test_both_login_pages_render_the_selected_locale_and_keep_language_switching(): void
    {
        foreach (['fr' => 'en', 'en' => 'fr'] as $locale => $other) {
            $this->get('/'.$locale.'/login?source=navigation')->assertOk()
                ->assertSee('<html lang="'.$locale.'">', false)
                ->assertSee(__('login.meta_title', [], $locale))
                ->assertSee(__('login.welcome', [], $locale))
                ->assertSee(__('access.login_notice_copy', [], $locale))
                ->assertSee('href="/'.$other.'/login?source=navigation"', false)
                ->assertSee('data-access-form', false)
                ->assertSee('aria-controls="login-password"', false)
                ->assertSee('aria-pressed="false"', false)
                ->assertSessionHas('locale', $locale);
        }
    }

    public function test_public_login_links_point_to_the_localized_login_page(): void
    {
        foreach (['fr', 'en'] as $locale) {
            foreach (['', '/features', '/how-it-works', '/pricing', '/login', '/previews/public'] as $page) {
                $this->get('/'.$locale.$page)->assertOk()
                    ->assertSee('href="'.route('marketing.login', ['locale' => $locale]).'"', false)
                    ->assertDontSee('#account-preview', false)
                    ->assertDontSee('href="#login"', false);
            }
        }
    }

    public function test_login_uses_named_post_fields_and_csrf(): void
    {
        foreach (['fr', 'en'] as $locale) {
            $html = $this->get('/'.$locale.'/login')->assertOk()->getContent();
            foreach (['email', 'password', 'remember', '_token'] as $field) {
                $this->assertStringContainsString('name="'.$field.'"', $html);
            }
            $this->assertStringContainsString('method="post"', $html);
            $this->assertStringNotContainsString('data-login-preview', $html);
            $this->assertStringContainsString('id="password-help"', $html);
            $this->post('/'.$locale.'/login')->assertSessionHasErrors(['email', 'password']);
        }
        $this->get('/de/login')->assertNotFound();
    }

    public function test_login_translation_catalogs_are_complete(): void
    {
        $expected = Arr::dot(require lang_path('fr/login.php'));
        foreach (array_keys(config('localization.supported')) as $locale) {
            $catalog = Arr::dot(require lang_path($locale.'/login.php'));
            $this->assertSame(array_keys($expected), array_keys($catalog));
            $this->assertNotContains('', array_values($catalog));
        }
    }
}
