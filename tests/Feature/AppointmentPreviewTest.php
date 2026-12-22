<?php

namespace Tests\Feature;

use App\Support\AppointmentPreview;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AppointmentPreviewTest extends TestCase
{
    public function test_localized_routes_sidebar_and_language_switch_preserve_context(): void
    {
        foreach (['fr' => 'en', 'en' => 'fr'] as $locale => $other) {
            foreach (['', '/create?patient=lea-martin', '/next-lea-martin', '/next-lea-martin/edit'] as $path) {
                $html = $this->get('/'.$locale.'/previews/nutritionist/appointments'.$path)->assertOk()
                    ->assertSee('<html lang="'.$locale.'">', false)
                    ->assertDontSee('class="patient-preview-banner"', false)
                    ->assertSee('href="/'.$other.'/previews/nutritionist/appointments'.$path.'"', false)
                    ->assertSee('href="'.route('preview.appointments.index', ['locale' => $locale]).'" class="workspace-nav__link is-active"', false)
                    ->assertSessionHas('locale', $locale)->getContent();
                $this->assertDoesNotMatchRegularExpression('/appointments\.[a-z_]+/', $html);
                preg_match_all('/\bid="([^"]+)"/', $html, $ids);
                $this->assertSame(count($ids[1]), count(array_unique($ids[1])));
            }
        }
        $this->get('/')->assertRedirect('/fr');
    }

    public function test_every_fixture_resolves_and_consultation_identity_and_dates_agree(): void
    {
        $records = AppointmentPreview::records();
        $this->assertSame(count($records), count(array_unique(array_column($records, 'id'))));
        foreach ($records as $record) {
            $patient = AppointmentPreview::patient($record['patient_id']);
            $this->assertNotEmpty($patient);
            $this->assertArrayNotHasKey('first_name', $record);
            $this->get('/fr/previews/nutritionist/appointments/'.$record['id'])->assertOk()
                ->assertSee($patient['first_name'].' '.$patient['last_name'])
                ->assertSee(route('preview.patients.show', ['locale' => 'fr', 'patient' => $patient['id']]));
            if ($record['consultation_id']) {
                $consultation = collect(config('consultation-preview.records'))->firstWhere('id', $record['consultation_id']);
                $this->assertSame($consultation['patient_id'], $record['patient_id']);
                $this->assertSame($consultation['date'], $record['date']);
                $this->assertSame($consultation['duration'], $record['duration']);
                $this->get('/en/previews/nutritionist/consultations/'.$consultation['id'])->assertOk()
                    ->assertSee(route('preview.appointments.show', ['locale' => 'en', 'fixture' => $record['id']]));
            }
        }
    }

    public function test_patient_and_consultation_connections_and_dashboard_use_shared_records(): void
    {
        foreach (['fr', 'en'] as $locale) {
            $this->get('/'.$locale.'/previews/nutritionist/patients/lea-martin')->assertOk()
                ->assertSee(route('preview.appointments.create', ['locale' => $locale, 'patient' => 'lea-martin']))
                ->assertSee(route('preview.appointments.show', ['locale' => $locale, 'fixture' => 'next-lea-martin']))
                ->assertSee(route('preview.appointments.show', ['locale' => $locale, 'fixture' => 'visit-lea-martin-1']));
            $this->get('/'.$locale.'/previews/nutritionist/appointments/next-lea-martin')->assertOk()
                ->assertSee(route('preview.consultations.create', ['locale' => $locale, 'patient' => 'lea-martin']));
            $this->get('/'.$locale.'/previews/nutritionist/appointments/visit-lea-martin-1')->assertOk()
                ->assertSee(route('preview.consultations.show', ['locale' => $locale, 'fixture' => 'lea-martin-1']));
            $dashboard=$this->get('/'.$locale.'/previews/nutritionist')->assertOk()
                ->assertSee(__('appointments.today_count', [], $locale))->getContent();
            $dom=new \DOMDocument();@$dom->loadHTML('<?xml encoding="UTF-8">'.$dashboard);
            $region=(new \DOMXPath($dom))->query('//*[@data-dashboard-appointments]')->item(0);
            $this->assertNotNull($region);
            $this->assertStringNotContainsString('Camille Bernard',$region->textContent);
        }
    }

    public function test_invalid_identifiers_and_prefill_are_safe_and_only_get_routes_exist(): void
    {
        foreach (['/unknown', '/unknown/edit', '/create?patient=unknown', '/create?patient[]=lea-martin', '/create?date=2026-02-31', '/create?time=25:00', '/create?date[]=bad'] as $path) {
            $this->get('/fr/previews/nutritionist/appointments'.$path)->assertNotFound();
        }
        $this->get('/de/previews/nutritionist/appointments')->assertNotFound();
        foreach (['', '/create', '/next-lea-martin', '/next-lea-martin/edit'] as $path) {
            foreach (['post','put','patch','delete'] as $method) $this->{$method}('/fr/previews/nutritionist/appointments'.$path)->assertStatus(405);
        }
        $names = [];
        foreach (Route::getRoutes() as $route) {
            if ($route->getName()) $names[] = $route->getName();
            if (str_starts_with($route->getName() ?? '', 'preview.appointments.')) $this->assertSame(['GET','HEAD'], $route->methods());
        }
        $this->assertSame(count($names), count(array_unique($names)));
    }

    public function test_forms_preselect_and_restore_fixtures_without_submittable_field_names(): void
    {
        foreach (['fr','en'] as $locale) {
            $this->get('/'.$locale.'/previews/nutritionist/appointments/create?patient=lea-martin&date=2026-11-20&time=14:30')->assertOk()
                ->assertSee('value="lea-martin" selected', false)->assertSee('value="2026-11-20"', false)->assertSee('value="14:30"', false);
            foreach (['/create','/next-lea-martin/edit'] as $path) {
                $url = '/'.$locale.'/previews/nutritionist/appointments'.$path;
                $html = $this->get($url)->assertOk()->getContent();
                preg_match('/<form\b[^>]*data-appointment-form[^>]*>(.*?)<\/form>/s', $html, $form);
                $this->assertNotEmpty($form[1]);
                $this->assertStringContainsString('disabled data-appointment-fields', $form[1]);
                preg_match_all('/<(?:input|select|textarea)\b[^>]*>/', $form[1], $fields);
                foreach ($fields[0] as $field) $this->assertDoesNotMatchRegularExpression('/\bname\s*=/', $field);
                $this->assertSame($html, $this->get($url)->getContent());
            }
            $this->get('/'.$locale.'/previews/nutritionist/appointments/next-lea-martin/edit')->assertOk()
                ->assertSee('value="2026-11-18"', false)->assertSee('value="10:30"', false)
                ->assertSee(__('appointments.updated', [], $locale));
        }
    }

    public function test_translation_catalogs_match_and_dates_are_localized(): void
    {
        $fr = Arr::dot(require lang_path('fr/appointments.php'));
        $en = Arr::dot(require lang_path('en/appointments.php'));
        $this->assertSame(array_keys($fr), array_keys($en));
        $this->assertNotContains('', array_values($fr));$this->assertNotContains('', array_values($en));
        $this->get('/fr/previews/nutritionist/appointments/next-lea-martin')->assertOk()->assertSee('18 nov. 2026');
        $this->get('/en/previews/nutritionist/appointments/next-lea-martin')->assertOk()->assertSee('Nov 18, 2026');
    }
}
