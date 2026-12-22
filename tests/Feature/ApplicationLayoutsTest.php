<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApplicationLayoutsTest extends TestCase
{
    public function test_all_four_preview_layouts_render_in_both_locales(): void
    {
        $previews = [
            '/public' => ['Nutrition for every day', 'La nutrition au quotidien'],
            '/nutritionist' => ['Practice overview', 'Vue du cabinet'],
            '/patient' => ['Your nutrition space', 'Votre espace nutrition'],
            '/super-admin' => ['Administration overview', 'Vue administration'],
        ];

        foreach ($previews as $path => [$englishTitle, $frenchTitle]) {
            $english = $this->get('/en/previews'.$path);
            $english->assertOk()
                ->assertSee('<html lang="en">', false)
                ->assertSee($englishTitle);
            $this->assertDoesNotMatchRegularExpression('/layouts\.[a-z_]+/', $english->getContent());

            $french = $this->get('/fr/previews'.$path);
            $french->assertOk()
                ->assertSee('<html lang="fr">', false)
                ->assertSee($frenchTitle);
            $this->assertDoesNotMatchRegularExpression('/layouts\.[a-z_]+/', $french->getContent());
        }
    }

    public function test_language_switcher_preserves_each_named_preview_route(): void
    {
        $this->get('/fr/previews/nutritionist')
            ->assertSee('href="/en/previews/nutritionist"', false)
            ->assertSee('href="/fr/previews/nutritionist"', false);

        $this->get('/en/previews/super-admin?range=month')
            ->assertSee('href="/fr/previews/super-admin?range=month"', false);
    }

    public function test_workspaces_have_separate_sidebar_structures_and_mobile_controls(): void
    {
        $this->get('/en/previews/nutritionist')
            ->assertSee('id="nutritionist-sidebar"', false)
            ->assertSee('data-sidebar-toggle', false)
            ->assertSee('Patients')
            ->assertSee('AI Consultations');

        $this->get('/en/previews/super-admin')
            ->assertSee('id="admin-sidebar"', false)
            ->assertSee('class="admin-sidebar', false)
            ->assertSee('Languages')
            ->assertSee('Audit Logs');
    }

    public function test_layout_translation_catalogs_have_matching_keys(): void
    {
        $english = require lang_path('en/layouts.php');
        $french = require lang_path('fr/layouts.php');

        $this->assertSame(array_keys($english), array_keys($french));
        $this->assertNotContains('', array_values($english));
        $this->assertNotContains('', array_values($french));
    }
}
