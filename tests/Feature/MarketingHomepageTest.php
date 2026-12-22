<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Tests\TestCase;

class MarketingHomepageTest extends TestCase
{
    public function test_homepages_render_in_both_locales_and_keep_language_links_on_the_homepage(): void
    {
        foreach (['fr' => 'en', 'en' => 'fr'] as $locale => $otherLocale) {
            $this->get('/'.$locale.'?source=homepage')->assertOk()
                ->assertSee('<html lang="'.$locale.'">', false)
                ->assertSee('href="/'.$otherLocale.'?source=homepage"', false)
                ->assertSee(__('marketing.hero_title', [], $locale))
                ->assertDontSee($locale === 'fr' ? 'Produit en développement' : 'Product in development')
                ->assertSee(__('marketing.availability_copy', [], $locale))
                ->assertDontSee('<form', false)
                ->assertSessionHas('locale', $locale);
        }
    }

    public function test_homepage_section_and_placeholder_links_have_real_destinations(): void
    {
        foreach (['fr', 'en'] as $locale) {
            $html = $this->get('/'.$locale)->assertOk()->getContent();
            preg_match_all('/\bid="([^"]+)"/', $html, $ids);
            preg_match_all('/href="#([^"]+)"/', $html, $anchors);
            foreach (array_unique($anchors[1]) as $anchor) {
                $this->assertContains($anchor, $ids[1], 'Missing homepage destination: '.$anchor);
            }
            $this->assertCount(count(array_unique($ids[1])), $ids[1], 'IDs must be unique.');
            $this->assertStringNotContainsString('marketing.', $html, 'Translation keys should not appear in the page.');
        }
    }

    public function test_marketing_translation_catalogs_have_complete_matching_keys(): void
    {
        $french = Arr::dot(require lang_path('fr/marketing.php'));
        foreach (array_keys(config('localization.supported')) as $locale) {
            $catalog = Arr::dot(require lang_path($locale.'/marketing.php'));
            $this->assertSame(array_keys($french), array_keys($catalog));
            $this->assertNotContains('', array_values($catalog));
        }
    }
}
