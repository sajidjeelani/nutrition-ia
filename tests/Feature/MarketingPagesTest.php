<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Tests\TestCase;

class MarketingPagesTest extends TestCase
{
    private const PAGES = ['features' => 'features', 'how-it-works' => 'how', 'pricing' => 'pricing'];

    public function test_all_pages_render_localized_metadata_navigation_and_language_links(): void
    {
        $base = rtrim(config('app.url'), '/');
        foreach (['fr' => 'en', 'en' => 'fr'] as $locale => $other) {
            foreach (self::PAGES as $path => $key) {
                $this->get('/'.$locale.'/'.$path.'?source=preview')->assertOk()
                    ->assertSee('<html lang="'.$locale.'">', false)
                    ->assertSee(__('marketing_pages.'.$key.'.meta_title', [], $locale))
                    ->assertSee(__('marketing_pages.'.$key.'.meta_description', [], $locale))
                    ->assertSee('href="/'.$other.'/'.$path.'?source=preview"', false)
                    ->assertSee('<link rel="canonical" href="'.$base.'/'.$locale.'/'.$path.'">', false)
                    ->assertSee('hreflang="'.$other.'" href="'.$base.'/'.$other.'/'.$path.'"', false)
                    ->assertSee('hreflang="x-default" href="'.$base.'/fr/'.$path.'"', false)
                    ->assertSee('aria-current="page"', false)
                    ->assertSessionHas('locale', $locale);
            }
        }
    }

    public function test_new_pages_have_unique_ids_resolved_links_and_no_backend_forms(): void
    {
        foreach (['fr', 'en'] as $locale) {
            $home = $this->get('/'.$locale)->assertOk()->getContent();
            foreach (self::PAGES as $path => $key) {
                $html = $this->get('/'.$locale.'/'.$path)->assertOk()->getContent();
                preg_match_all('/\bid="([^"]+)"/', $html, $ids);
                $this->assertCount(count(array_unique($ids[1])), $ids[1]);
                $this->assertSame(1, preg_match_all('/<h1\b/', $html));
                $this->assertStringNotContainsString('marketing_pages.', $html);
                $this->assertStringNotContainsString('<form', $html);
                preg_match_all('/<a\b[^>]*\bhref="([^"]+)"/', $html, $links);
                foreach (array_unique($links[1]) as $href) {
                    $url = parse_url(html_entity_decode($href));
                    $destinationPath = $url['path'] ?? '/'.$locale.'/'.$path;
                    $allowed = ['/'.$locale, '/'.$locale.'/features', '/'.$locale.'/how-it-works', '/'.$locale.'/pricing', '/'.$locale.'/login', '/'.$locale.'/previews/nutritionist', '/fr/'.$path, '/en/'.$path];
                    $this->assertContains($destinationPath, $allowed, 'Unexpected destination: '.$href);
                    if (isset($url['fragment'])) {
                        $destination = $destinationPath === '/'.$locale ? $home : $html;
                        $this->assertStringContainsString('id="'.$url['fragment'].'"', $destination, 'Missing anchor: '.$href);
                    }
                }
            }
        }
    }

    public function test_pricing_has_no_amounts_and_all_entitlements_are_unconfirmed(): void
    {
        foreach (['fr', 'en'] as $locale) {
            $html = $this->get('/'.$locale.'/pricing')->assertOk()->getContent();
            $this->assertStringNotContainsString('€', $html);
            $this->assertSame(27, substr_count($html, '<td>'.__('marketing_pages.shared.tbc', [], $locale).'</td>'));
            $this->assertStringContainsString('scope="row"', $html);
            $this->assertStringContainsString('tabindex="0"', $html);
            $this->assertStringContainsString('data-bs-toggle="collapse"', $html);
            $this->assertStringContainsString(__('marketing_pages.pricing.notice', [], $locale), $html);
        }
    }

    public function test_new_catalogs_are_complete_and_unsupported_locales_are_rejected(): void
    {
        $expected = Arr::dot(require lang_path('fr/marketing_pages.php'));
        foreach (array_keys(config('localization.supported')) as $locale) {
            $catalog = Arr::dot(require lang_path($locale.'/marketing_pages.php'));
            $this->assertSame(array_keys($expected), array_keys($catalog));
            $this->assertNotContains('', array_values($catalog));
        }
        foreach (array_keys(self::PAGES) as $path) {
            $this->get('/de/'.$path)->assertNotFound();
        }
    }
}
