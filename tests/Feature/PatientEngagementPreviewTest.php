<?php
namespace Tests\Feature;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class PatientEngagementPreviewTest extends TestCase
{
    public function test_localized_fixture_is_patient_only_and_has_no_database_or_ai_access(): void
    {
        DB::shouldReceive('connection')->never(); Http::preventStrayRequests();
        foreach (['fr','en'] as $locale) {
            $response=$this->get('/'.$locale.'/previews/patient/plan')->assertOk()->assertHeader('Cache-Control','no-store, private')
                ->assertSee('data-engagement-standalone', false)->assertSee('data-engagement-tab="today"', false)
                ->assertSee('data-engagement-tab="plan"', false)->assertSee('data-engagement-tab="progress"', false);
            preg_match('/data-engagement-config="([^"]*)"/', $response->getContent(), $matches);
            $config=json_decode(html_entity_decode($matches[1], ENT_QUOTES), true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame('Léa Martin', $config['patientName']);
            $this->assertSame(__('engagement.fixture.title', [], $locale), $config['plan']['plan_title']);
            $this->assertCount(2, $config['plan']['meal_days']);
            foreach (['practitioner_notes','evidence','provider','review_flags','transcript','nutrition'] as $private) $this->assertArrayNotHasKey($private, $config['plan']);
            $this->assertArrayNotHasKey('evidence', $config['plan']['meal_days'][0]['meals'][0]);
            $this->assertArrayNotHasKey('checkins', $config);
            $labels[$locale]=array_keys($config['labels']);
        }
        $this->assertSame($labels['fr'], $labels['en']); Http::assertNothingSent();
    }
    public function test_locale_boundaries_and_no_write_route(): void
    {
        $this->get('/de/previews/patient/plan')->assertNotFound();
        $this->postJson('/en/previews/patient/plan', ['status'=>'completed'])->assertStatus(405);
        $this->get('/')->assertRedirect('/fr');
    }
    public function test_existing_workspace_integrates_engagement_after_approval_only(): void
    {
        $this->get('/en/previews/nutritionist/consultations/lea-martin-1/workspace')->assertOk()
            ->assertSee('data-patient-engagement-open hidden',false)->assertSee('data-patient-engagement-shell hidden',false);
    }
}
