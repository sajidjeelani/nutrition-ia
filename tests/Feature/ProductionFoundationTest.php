<?php

namespace Tests\Feature;

use App\Models\{Patient, User};
use App\Services\AI\{AiPipelineException, OpenAiClient, OpenRouterClient};
use App\Services\Security\ProductionReadiness;
use Database\Seeders\{DevelopmentAuthSeeder, DevelopmentClinicalSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Http, Route};
use Tests\TestCase;

class ProductionFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        Http::preventStrayRequests();
    }

    public function test_environment_defaults_fail_closed_outside_development(): void
    {
        $previousEnv = $_ENV;
        $previousServer = $_SERVER;
        $previousProcess = getenv('AI_ENABLED');
        try {
            unset($_ENV['AI_ENABLED'], $_SERVER['AI_ENABLED']);
            putenv('AI_ENABLED');
            foreach (['production' => false, 'staging' => false, 'local' => true, 'testing' => true] as $name => $expected) {
                $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = $name;
                $this->assertSame($expected, (require config_path('ai.php'))['enabled']);
            }
            $_ENV['AI_ENABLED'] = $_SERVER['AI_ENABLED'] = 'false';
            $this->assertFalse((require config_path('ai.php'))['enabled']);
        } finally {
            $_ENV = $previousEnv;
            $_SERVER = $previousServer;
            $previousProcess === false ? putenv('AI_ENABLED') : putenv('AI_ENABLED='.$previousProcess);
        }
    }

    public function test_both_outbound_clients_refuse_before_credentials_or_http_when_disabled(): void
    {
        config(['ai.enabled' => false]);
        foreach ([OpenAiClient::class, OpenRouterClient::class] as $client) {
            try { app($client)->request(); $this->fail('Disabled AI must refuse'); }
            catch (AiPipelineException $e) {
                $this->assertSame('ai_unavailable', $e->reason);
                $this->assertSame(503, $e->httpStatus);
            }
        }
        Http::assertNothingSent();
    }

    public function test_production_enabled_ai_requires_explicit_provider_approval(): void
    {
        $this->app->instance('env', 'production');
        config(['ai.enabled' => true, 'ai.providers.openai' => 'NOT REVIEWED', 'ai.providers.openrouter' => 'DEVELOPMENT ONLY']);
        foreach ([OpenAiClient::class, OpenRouterClient::class] as $client) {
            try { app($client)->request(); $this->fail('Unapproved provider must refuse'); }
            catch (AiPipelineException $e) { $this->assertSame('ai_unavailable', $e->reason); }
        }
        Http::assertNothingSent();
    }

    public function test_local_enabled_client_keeps_existing_provider_behavior(): void
    {
        config(['ai.enabled' => true, 'voice-poc.api_key' => 'fictional-testing-key']);
        Http::fake(['api.openai.com/*' => Http::response(['status' => 'completed'])]);
        app(OpenAiClient::class)->request()->post('/responses', ['store' => false]);
        Http::assertSentCount(1);
    }

    public function test_every_current_ai_http_action_has_early_guard(): void
    {
        $controllers = ['ConsultationScribeController', 'NutritionPlanController', 'ClinicalDocumentController', 'HealthLiteracyController', 'PractitionerVoiceController', 'VoicePatientExtractionController', 'StoredPlanController', 'StoredDocumentController', 'StoredLiteracyController'];
        $checked = 0;
        foreach (Route::getRoutes() as $route) {
            [$class, $method] = array_pad(explode('@', $route->getActionName()), 2, null);
            if (! in_array(class_basename($class), $controllers, true) || ! in_array($method, ['generate', 'analyze', 'process'], true)) continue;
            $this->assertContains(\App\Http\Middleware\AiAvailable::class, $route->gatherMiddleware(), $route->getName());
            $checked++;
        }
        $this->assertGreaterThanOrEqual(14, $checked);
    }

    public function test_disabled_generation_returns_translated_503_before_stream_or_upload_validation(): void
    {
        config(['ai.enabled' => false]);
        foreach (['fr', 'en'] as $locale) {
            $response = $this->post('/'.$locale.'/poc/voice-patient-extraction/process');
            $response->assertStatus(503)->assertHeader('Cache-Control', 'no-store, private')
                ->assertExactJson(['message' => trans('poc_voice.errors.ai_unavailable', [], $locale)]);
        }
        Http::assertNothingSent();
    }

    public function test_ai_outage_preserves_normal_clinical_reads_and_manual_save(): void
    {
        $this->seed([DevelopmentClinicalSeeder::class, DevelopmentAuthSeeder::class]);
        $this->actingAs(User::where('email', DevelopmentAuthSeeder::EMAIL)->firstOrFail());
        config(['ai.enabled' => false]);
        $patient = Patient::firstOrFail();
        $this->get('/en/nutritionist/patients/'.$patient->public_id)->assertOk();
        $this->post('/en/nutritionist/patients', ['first_name'=>'Fictional', 'last_name'=>'Offline', 'preferred_language'=>'en', 'status'=>'active'])->assertRedirect();
        $this->assertDatabaseHas('patients', ['first_name'=>'Fictional', 'last_name'=>'Offline']);
        $this->post('/en/nutritionist/consultations/not-a-real-id/nutrition-plans/generate')->assertStatus(503)
            ->assertJsonPath('message', trans('poc_voice.errors.ai_unavailable', [], 'en'));
        Http::assertNothingSent();
    }

    public function test_public_health_is_minimal_and_not_a_dependency_dump(): void
    {
        $this->get('/up')->assertOk()->assertExactJson(['status'=>'ok'])->assertHeader('Cache-Control', 'no-store, private');
        $this->productionConfiguration();
        config(['ai.enabled'=>false]);
        $this->get('/up')->assertOk()->assertExactJson(['status'=>'ok']);
        config(['app.debug'=>true]);
        $this->get('/up')->assertStatus(503)->assertSee('Service unavailable.')->assertDontSee('sqlite')->assertDontSee('Exception');
    }

    public function test_readiness_is_bounded_read_only_and_reports_missing_foundations(): void
    {
        config(['production.canonical_host'=>null, 'production.secret_management'=>false, 'production.backup_verified_at'=>'2999-01-01', 'ai.enabled'=>true, 'ai.providers.openai'=>'NOT REVIEWED']);
        $issues = app(ProductionReadiness::class)->issues();
        $this->assertContains('canonical_host_unconfirmed', $issues);
        $this->assertContains('backup_verified_at_missing_or_stale', $issues);
        $this->assertContains('ai_provider_approval_missing', $issues);
        $this->artisan('seve:security-check')->expectsOutputToContain('Production deployment checks incomplete.')->assertSuccessful();
        Http::assertNothingSent();
    }
}
