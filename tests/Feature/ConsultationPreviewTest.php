<?php

namespace Tests\Feature;

use App\Support\LocaleUrl;
use Illuminate\Support\Arr;
use Tests\TestCase;

class ConsultationPreviewTest extends TestCase
{
    public function test_localized_pages_render_and_keep_their_fixture_and_language(): void
    {
        foreach (['fr' => 'en', 'en' => 'fr'] as $locale => $other) {
            foreach (['', '/create?patient=lea-martin', '/lea-martin-1', '/lea-martin-1/workspace', '/lea-martin-1/review'] as $path) {
                $html = $this->get('/'.$locale.'/previews/nutritionist/consultations'.$path)->assertOk()
                    ->assertSee('<html lang="'.$locale.'">', false)
                    ->assertDontSee('class="consultation-disclosure"', false)
                    ->assertSee('href="/'.$other.'/previews/nutritionist/consultations'.$path.'"', false)
                    ->assertSessionHas('locale', $locale)->getContent();
                $this->assertDoesNotMatchRegularExpression('/consultations\.[a-z_]+/', $html);
            }
        }
    }

    public function test_fixtures_reuse_patient_identity_and_patient_links_are_bidirectional(): void
    {
        $patients = collect(config('patient-preview.patients'));
        $records = config('consultation-preview.records');
        $this->assertCount($patients->count() * 3, $records);
        foreach ($records as $record) {
            $patient = $patients->firstWhere('id', $record['patient_id']);
            $this->assertNotNull($patient);
            $this->get('/fr/previews/nutritionist/consultations/'.$record['id'])->assertOk()
                ->assertSee($patient['first_name'].' '.$patient['last_name'])
                ->assertSee(route('preview.patients.show', ['locale' => 'fr', 'patient' => $patient['id']]));
        }
        foreach (['fr', 'en'] as $locale) {
            $this->get('/'.$locale.'/previews/nutritionist/patients/lea-martin')->assertOk()
                ->assertSee(route('preview.consultations.create', ['locale' => $locale, 'patient' => 'lea-martin']))
                ->assertSee(route('preview.consultations.show', ['locale' => $locale, 'fixture' => 'lea-martin-1']));
            $this->get('/'.$locale.'/previews/nutritionist/consultations/create?patient=lea-martin')->assertOk()
                ->assertSee('value="lea-martin" selected', false);
            $this->get('/'.$locale.'/previews/nutritionist/consultations')->assertOk()
                ->assertSee('class="workspace-nav__link is-active"', false);
        }
    }

    public function test_unknown_fixtures_and_mutations_are_rejected(): void
    {
        foreach (['fr', 'en'] as $locale) {
            foreach (['/unknown', '/unknown/workspace', '/unknown/review', '/create?patient=unknown', '/create?patient[]=lea-martin'] as $path) {
                $this->get('/'.$locale.'/previews/nutritionist/consultations'.$path)->assertNotFound();
            }
            foreach (['', '/create', '/lea-martin-1', '/lea-martin-1/workspace', '/lea-martin-1/review'] as $path) {
                $this->post('/'.$locale.'/previews/nutritionist/consultations'.$path)->assertStatus(405);
                $this->put('/'.$locale.'/previews/nutritionist/consultations'.$path)->assertStatus(405);
            }
        }
    }

    public function test_safe_defaults_review_warnings_and_translation_catalogs(): void
    {
        $fr = Arr::dot(require lang_path('fr/consultations.php'));
        $en = Arr::dot(require lang_path('en/consultations.php'));
        $this->assertSame(array_keys($fr), array_keys($en));
        $this->assertNotContains('', array_values($fr));
        $this->assertNotContains('', array_values($en));
        foreach (['fr', 'en'] as $locale) {
            $html = $this->get('/'.$locale.'/previews/nutritionist/consultations/create')->assertOk()->getContent();
            preg_match('/<form\b.*?<\/form>/s', $html, $form);
            $this->assertNotEmpty($form);
            $this->assertStringContainsString('disabled data-setup-fields', $form[0]);
            $this->assertStringContainsString('id="setup-consent"', $form[0]);
            preg_match_all('/<(?:input|select|textarea)\b[^>]*>/', $form[0], $controls);
            foreach ($controls[0] as $control) $this->assertDoesNotMatchRegularExpression('/\bname\s*=/', $control);
            $workspace = $this->get('/'.$locale.'/previews/nutritionist/consultations/lea-martin-1/workspace')->assertOk()->getContent();
            $this->assertMatchesRegularExpression('/data-scribe-action="start"[^>]*disabled/', $workspace);
            $this->assertStringContainsString('data-scribe-consent', $workspace);
            $this->assertStringContainsString(__('scribe.states.ready', [], $locale), $workspace);
            $review = $this->get('/'.$locale.'/previews/nutritionist/consultations/lea-martin-1/review')->assertOk()->getContent();
            foreach (['general','soap','adime'] as $format) $this->assertStringContainsString('data-note-group="'.$format.'"', $review);
            $this->assertStringContainsString(__('consultations.notes.adime.1', [], $locale), $review);
            $this->assertStringContainsString(__('consultations.approval_copy', [], $locale), $review);
            $this->assertStringContainsString('data-preview-approval disabled', $review);
            preg_match_all('/\bid="([^"]+)"/', $review, $ids);
            $this->assertCount(count(array_unique($ids[1])), $ids[1]);
        }
    }
}
