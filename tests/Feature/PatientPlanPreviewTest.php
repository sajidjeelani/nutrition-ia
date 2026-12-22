<?php
namespace Tests\Feature;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class PatientPlanPreviewTest extends TestCase
{
    public function test_both_workspace_locales_include_separate_patient_presentation_and_matching_labels_without_ai_requests(): void
    {
        Http::preventStrayRequests();
        foreach (['fr','en'] as $locale) {
            $this->get('/'.$locale.'/previews/nutritionist/consultations/lea-martin-1/workspace')->assertOk()
                ->assertSee('data-patient-plan-content', false)->assertSee('data-patient-preview-open hidden', false)
                ->assertSee('data-patient-notes-visible', false)->assertSee('data-patient-preview-print', false)
                ->assertSee(__('nutrition_plan.patient_preview.open', [], $locale))->assertDontSee('nutrition_plan.patient_preview.');
            $labels = require lang_path($locale.'/nutrition_plan.php');
            $this->assertNotEmpty($labels['regenerate_meal_confirm']);
            $this->assertIsString(json_encode($labels, JSON_THROW_ON_ERROR));
            $html = $this->get('/'.$locale.'/previews/nutritionist/consultations/lea-martin-1/workspace')->getContent();
            preg_match('/data-plan-config="([^"]*)"/', $html, $matches);
            $decoded = json_decode(html_entity_decode($matches[1], ENT_QUOTES), true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame($labels['patient_preview']['open'], $decoded['labels']['patient_preview']['open']);
            $keys[$locale] = array_keys($labels['patient_preview']);
        }
        $this->assertSame($keys['fr'], $keys['en']);
        Http::assertNothingSent();
    }
}
