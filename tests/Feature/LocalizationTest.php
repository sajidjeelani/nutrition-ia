<?php

namespace Tests\Feature;

use Tests\TestCase;

class LocalizationTest extends TestCase
{
    public function test_root_always_redirects_to_french_even_with_an_english_session(): void
    {
        $this->withSession(['locale' => 'en'])->get('/')->assertRedirect('/fr');
        $this->get('/fr')->assertOk()->assertSessionHas('locale', 'fr');
        $this->get('/en')->assertOk()->assertSessionHas('locale', 'en');
    }

    public function test_preview_pages_use_the_url_locale_and_store_the_preference(): void
    {
        $this->get('/fr/ui-kit')->assertOk()
            ->assertSee('<html lang="fr">', false)
            ->assertSee('Chaque détail,')
            ->assertSee('Champs de saisie')
            ->assertSee('Tableau adaptable')
            ->assertSessionHas('locale', 'fr');

        $this->get('/en/ui-kit')->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Every detail,')
            ->assertSee('Input fields')
            ->assertSee('Responsive table')
            ->assertSessionHas('locale', 'en');

        $this->get('/fr/ui-kit')->assertSessionHas('locale', 'fr');
    }

    public function test_language_links_keep_the_page_and_query_parameters(): void
    {
        $this->get('/fr/ui-kit?sample=spacing')->assertOk()
            ->assertSee('href="/en/ui-kit?sample=spacing"', false)
            ->assertSee('aria-current="true"', false);
        $this->get('/en/ui-kit?sample=spacing')->assertOk()
            ->assertSee('href="/fr/ui-kit?sample=spacing"', false);
    }

    public function test_unsupported_locales_and_missing_pages_return_404(): void
    {
        $this->get('/de/ui-kit')->assertNotFound();
        $this->get('/fr/unknown')->assertNotFound();
        $this->get('/ui-kit')->assertNotFound();
    }

    public function test_all_registered_languages_have_matching_translation_keys(): void
    {
        // Registry is read at route registration, so new languages require a
        // route-cache rebuild when deployed. Every configured locale has copy.
        $expected = array_keys(require lang_path('fr/ui.php'));
        foreach (array_keys(config('localization.supported')) as $locale) {
            $translations = require lang_path($locale.'/ui.php');
            $this->assertSame($expected, array_keys($translations));
            $this->assertNotContains('', array_values($translations));
        }
    }

    public function test_ui_kit_renders_reusable_component_accessibility_and_interaction_hooks(): void
    {
        $this->get('/fr/ui-kit')->assertOk()
            ->assertSee('aria-label="Fil d’Ariane"', false)
            ->assertSee('role="progressbar"', false)
            ->assertSee('data-bs-toggle="tab"', false)
            ->assertSee('data-bs-target="#confirm-modal"', false)
            ->assertSee('data-confirmed-text=', false)
            ->assertSee('data-toast-trigger="kit-toast"', false)
            ->assertSee('data-table-row', false)
            ->assertSee('aria-invalid="true"', false);
    }
}
