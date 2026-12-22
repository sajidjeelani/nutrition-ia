<?php

namespace Tests\Feature;

use App\Models\{Patient, User};
use App\Services\Portal\PortalAccessStore;
use Database\Seeders\{DevelopmentAuthSeeder, DevelopmentClinicalSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Auth, Http};
use Tests\TestCase;

class HelpPageTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Help-Fictional-2026!';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        Http::preventStrayRequests();
        $this->seed([DevelopmentClinicalSeeder::class, DevelopmentAuthSeeder::class]);
    }

    private function practitioner(): void
    {
        $this->actingAs(User::where('email', DevelopmentAuthSeeder::EMAIL)->firstOrFail());
    }

    private function patientUser(): User
    {
        $patient = Patient::firstOrFail();
        $this->practitioner();
        $token = basename(app(PortalAccessStore::class)->invite($patient, $patient->email, 'en'));
        Auth::logout();
        session()->forget(['password_hash_web', 'current_practice_id']);

        return app(PortalAccessStore::class)->activate($token, self::PASSWORD, 'en');
    }

    public function test_practitioner_faq_renders_in_both_languages_with_navigation(): void
    {
        $this->practitioner();

        foreach (['en', 'fr'] as $locale) {
            app()->setLocale($locale);
            $response = $this->get("/{$locale}/nutritionist/help")->assertOk()
                ->assertSee(__('help.practitioner.heading'))
                ->assertSee(route('clinical.help', ['locale' => $locale]), false);

            foreach (__('help.practitioner.sections') as $section) {
                $response->assertSee($section['title']);
                foreach ($section['items'] as $item) {
                    $response->assertSee($item['question']);
                    if (isset($item['route'])) {
                        $response->assertSee(route($item['route'], ['locale' => $locale]), false);
                    }
                }
            }
        }
    }

    public function test_patient_faq_renders_in_both_languages_with_navigation(): void
    {
        $this->actingAs($this->patientUser());

        foreach (['en', 'fr'] as $locale) {
            app()->setLocale($locale);
            $response = $this->get("/{$locale}/patient/help")->assertOk()
                ->assertSee(__('help.patient.heading'))
                ->assertSee(route('patient.help', ['locale' => $locale]), false);

            foreach (__('help.patient.sections') as $section) {
                $response->assertSee($section['title']);
                foreach ($section['items'] as $item) {
                    $response->assertSee($item['question']);
                    if (isset($item['route'])) {
                        $response->assertSee(route($item['route'], ['locale' => $locale]), false);
                    }
                }
            }
        }
    }

    public function test_faq_pages_require_the_matching_sign_in(): void
    {
        $this->get('/en/nutritionist/help')->assertRedirect();
        $this->get('/en/patient/help')->assertRedirect();

        $this->actingAs($this->patientUser());
        $this->get('/en/nutritionist/help')->assertStatus(403);
    }

    public function test_english_and_french_faq_have_matching_structure(): void
    {
        foreach (['practitioner', 'patient'] as $audience) {
            $en = trans("help.{$audience}.sections", [], 'en');
            $fr = trans("help.{$audience}.sections", [], 'fr');
            $this->assertCount(count($en), $fr, $audience);
            foreach ($en as $i => $section) {
                $this->assertCount(count($section['items']), $fr[$i]['items'], "{$audience} section {$i}");
                foreach ($section['items'] as $j => $item) {
                    $this->assertSame($item['route'] ?? null, $fr[$i]['items'][$j]['route'] ?? null, "{$audience} {$i}.{$j}");
                }
            }
        }
    }
}
