<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Tests\TestCase;

class PatientPreviewTest extends TestCase
{
    public function test_all_four_pages_render_in_both_languages_and_keep_the_current_route(): void
    {
        $paths = ['', '/create', '/lea-martin', '/lea-martin/edit'];
        foreach (['fr' => 'en', 'en' => 'fr'] as $locale => $other) {
            foreach ($paths as $path) {
                $url = '/'.$locale.'/previews/nutritionist/patients'.$path;
                $response = $this->get($url.'?source=preview')->assertOk()
                    ->assertSee('<html lang="'.$locale.'">', false)
                    ->assertSee('class="patient-management"', false)
                    ->assertDontSee(__('patients.preview_copy', [], $locale))
                    ->assertSee('href="/'.$other.'/previews/nutritionist/patients'.$path.'?source=preview"', false)
                    ->assertSee('data-sidebar-toggle', false)
                    ->assertSessionHas('locale', $locale);
                $this->assertDoesNotMatchRegularExpression('/patients\.[a-z_]+/', $response->getContent());
            }
        }
    }

    public function test_sidebar_connects_the_dashboard_and_patient_previews(): void
    {
        foreach (['fr', 'en'] as $locale) {
            $patients = route('preview.patients.index', ['locale' => $locale]);
            $dashboard = route('preview.nutritionist', ['locale' => $locale]);
            $this->get('/'.$locale.'/previews/nutritionist')->assertOk()->assertSee('href="'.$patients.'"', false);
            $this->get('/'.$locale.'/previews/nutritionist/patients')->assertOk()
                ->assertSee('href="'.$patients.'" class="workspace-nav__link is-active"', false)
                ->assertSee('href="'.$dashboard.'"', false)
                ->assertSee('data-patient-list', false)
                ->assertSee('data-patient-empty', false)
                ->assertSee('data-patient-loading-state', false);
        }
    }

    public function test_each_fictional_record_has_a_working_profile_and_edit_page(): void
    {
        foreach (config('patient-preview.patients') as $patient) {
            $name = $patient['first_name'].' '.$patient['last_name'];
            $this->assertStringEndsWith('@example.test', $patient['email']);
            $this->get('/fr/previews/nutritionist/patients/'.$patient['id'])->assertOk()->assertSee($name)->assertSee($patient['email']);
            $this->get('/en/previews/nutritionist/patients/'.$patient['id'].'/edit')->assertOk()
                ->assertSee('value="'.e($patient['first_name']).'"', false)
                ->assertSee('value="'.e($patient['email']).'"', false);
        }
    }

    public function test_profiles_have_eight_complete_accessible_tab_panels(): void
    {
        foreach (['fr', 'en'] as $locale) {
            $html = $this->get('/'.$locale.'/previews/nutritionist/patients/lea-martin')->assertOk()->getContent();
            foreach (array_keys(__('patients.tabs', [], $locale)) as $tab) {
                $this->assertStringContainsString('aria-controls="patient-panel-'.$tab.'"', $html);
                $this->assertStringContainsString('id="patient-panel-'.$tab.'" role="tabpanel" aria-labelledby="patient-tab-'.$tab.'"', $html);
            }
            preg_match_all('/\bid="([^"]+)"/', $html, $ids);
            $this->assertCount(count(array_unique($ids[1])), $ids[1]);
            $this->assertStringContainsString(__('patients.ai_copy', [], $locale), $html);
            $this->assertStringContainsString(__('patients.modal_copy', [], $locale), $html);
        }
    }

    public function test_forms_do_not_submit_patient_fields_and_mutation_routes_do_not_exist(): void
    {
        foreach (['fr', 'en'] as $locale) {
            foreach (['/create', '/lea-martin/edit'] as $path) {
                $url = '/'.$locale.'/previews/nutritionist/patients'.$path;
                $html = $this->get($url)->assertOk()->getContent();
                $this->assertStringContainsString('data-patient-fields', $html);
                $this->assertStringContainsString('data-patient-validate', $html);
                $this->assertStringContainsString('id="patient-form-preview"', $html);
                preg_match('/<form\b[^>]*data-patient-form[^>]*>(.*?)<\/form>/s', $html, $form);
                $this->assertNotEmpty($form[1]);
                preg_match_all('/<(?:input|select|textarea)\b[^>]*>/', $form[1], $fields);
                foreach ($fields[0] as $field) {
                    $this->assertDoesNotMatchRegularExpression('/\bname\s*=/', $field);
                }
                $this->post($url)->assertStatus(405);
                $this->put($url)->assertStatus(405);
            }
        }
        $this->get('/fr/previews/nutritionist/patients/unknown')->assertNotFound();
        $this->get('/fr/previews/nutritionist/patients/unknown/edit')->assertNotFound();
        $this->get('/de/previews/nutritionist/patients')->assertNotFound();
    }

    public function test_unscheduled_profiles_do_not_show_pending_appointments(): void
    {
        foreach (['fr', 'en'] as $locale) {
            foreach (['sarah-lefebvre' => false, 'lea-martin' => true] as $id => $scheduled) {
                $html = $this->get('/'.$locale.'/previews/nutritionist/patients/'.$id)->assertOk()->getContent();
                preg_match('/id="patient-panel-appointments".*?<\/section>/s', $html, $panel);
                $this->assertNotEmpty($panel);
                if ($scheduled) {
                    $this->assertStringContainsString(__('patients.to_confirm', [], $locale), $panel[0]);
                    $this->assertStringContainsString(__('patients.mock.activity_items.2.body', [], $locale), $html);
                } else {
                    $this->assertStringContainsString(__('patients.not_scheduled', [], $locale), $panel[0]);
                    $this->assertStringNotContainsString(__('patients.to_confirm', [], $locale), $panel[0]);
                    $this->assertStringNotContainsString(__('patients.mock.activity_items.2.body', [], $locale), $html);
                }
            }
        }
    }

    public function test_catalogs_match_and_dates_are_localized(): void
    {
        $expected = Arr::dot(require lang_path('fr/patients.php'));
        foreach (array_keys(config('localization.supported')) as $locale) {
            $catalog = Arr::dot(require lang_path($locale.'/patients.php'));
            $this->assertSame(array_keys($expected), array_keys($catalog));
            $this->assertNotContains('', array_values($catalog));
        }
        $this->get('/fr/previews/nutritionist/patients/lea-martin')->assertSee('28 oct. 2026');
        $this->get('/en/previews/nutritionist/patients/lea-martin')->assertSee('Oct 28, 2026');
    }
}
