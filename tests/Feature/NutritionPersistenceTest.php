<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\NutritionPlan;
use App\Models\NutritionPlanIngredient;
use App\Models\Patient;
use App\Models\User;
use App\Services\AI\NutritionPlanService;
use App\Services\Audit\AuditLogger;
use App\Services\Audit\AuditStorageException;
use App\Services\Clinical\ConsultationStore;
use App\Services\Clinical\CurrentPractitioner;
use App\Services\Clinical\NutritionPlanStore;
use App\Services\Nutrition\NutritionCalculator;
use App\Services\Nutrition\PlanNutrition;
use Database\Seeders\DevelopmentClinicalSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class NutritionPersistenceTest extends TestCase
{
    use RefreshDatabase;

    private $patient;

    private $consultation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        Http::preventStrayRequests();
        $this->seed(DevelopmentClinicalSeeder::class);
        $this->seed(\Database\Seeders\DevelopmentAuthSeeder::class);
        $this->actingAs(\App\Models\User::where('email',\Database\Seeders\DevelopmentAuthSeeder::EMAIL)->firstOrFail());
        $this->patient = app(CurrentPractitioner::class)->patients()->firstOrFail();
        $this->consultation = $this->start($this->patient);
    }

    private function start($patient)
    {
        $c = new Consultation(['consultation_language' => 'en']);
        $c->practice_id = $patient->practice_id;
        $c->patient_id = $patient->id;
        $c->practitioner_id = app(CurrentPractitioner::class)->resolve()->id;
        $c->status = 'in_progress';
        $c->started_at = now();
        $c->save();
        $content = ConsultationStore::blank();
        $content['nutrition_goals'] = 'Regular breakfast';
        app(ConsultationStore::class)->save($c, ['transcript' => 'Fictional breakfast conversation', 'documentation' => $content, 'review' => ['format' => 'general', 'sections' => array_fill_keys(ConsultationStore::reviewKeys('general'), ['reviewed' => true, 'needs_clarification' => false])]]);

        return $c->fresh();
    }

    private function payload()
    {
        $plan = array_fill_keys(NutritionPlanService::FIELDS, null);
        $plan['plan_title'] = 'Fictional breakfast';
        $plan['primary_goals'] = 'Eat breakfast';
        $plan['practitioner_notes'] = 'PRIVATE-NOTE';
        $plan['uncertain_or_missing_information'] = 'PRIVATE-UNCERTAINTY';
        $plan['meal_days'] = [['_id' => (string) Str::uuid(), 'day' => 1, 'meals' => [['_id' => (string) Str::uuid(), 'meal_type' => 'breakfast', 'title' => 'Oats', 'description' => null, 'ingredients' => [['_id' => (string) Str::uuid(), 'name' => 'Oats', 'amount' => 40, 'unit' => 'g']], 'portion_guidance' => null, 'preparation_steps' => [], 'nutrition' => array_fill_keys(['calories_kcal', 'protein_g', 'carbohydrate_g', 'fat_g', 'fibre_g', 'source'], null), 'notes' => null, 'evidence' => []]]]];

        return ['public_id' => (string) Str::uuid(), 'version' => 0, 'locale' => 'en', 'patient_visible_notes' => false, 'plan' => $plan, 'states' => [[['reviewed' => true, 'needs_changes' => false, 'reasons' => []]]], 'goal_ids' => [(string) Str::uuid()]];
    }

    private function saveUrl($c = null)
    {
        return '/en/nutritionist/consultations/'.($c ?? $this->consultation)->public_id.'/nutrition-plans/save';
    }

    private function savePlan()
    {
        $r = $this->postJson($this->saveUrl(), $this->payload())->assertOk();

        return NutritionPlan::where('public_id', $r->json('snapshot.public_id'))->firstOrFail();
    }

    private function approve($plan)
    {
        $this->post('/en/nutritionist/nutrition-plans/'.$plan->public_id.'/approve', ['version' => $plan->version, 'confirmed' => 1])->assertRedirect();

        return $plan->fresh();
    }

    private function engagementUrl($plan, $patient = null)
    {
        return '/en/development/patients/'.($patient ?? $this->patient)->public_id.'/plans/'.$plan->public_id;
    }

    private function checkin($plan)
    {
        return ['date' => $plan->starts_on->format('Y-m-d'), 'meals' => [['id' => $plan->meals->first()->public_id, 'status' => 'completed', 'note' => 'Fictional comment']], 'goals' => [['id' => $plan->goals->first()->public_id, 'status' => 'working', 'note' => null]], 'daily' => ['status' => 'okay', 'note' => 'Fictional daily note']];
    }

    private function referenceCatalog(string $version, bool $active): array
    {
        $hashes = ['synthetic.xml' => hash('sha256', $version)];
        $dataset = DB::table('nutrition_datasets')->insertGetId([
            'source' => 'ciqual', 'name' => 'Synthetic test release', 'version' => $version, 'active_source' => $active ? 'ciqual' : null,
            'published_at' => '2026-01-01', 'imported_at' => now(), 'source_url' => 'https://example.test',
            'source_checksum' => hash('sha256', json_encode($hashes)), 'attribution' => 'TEST FIXTURE — NOT CIQUAL DATA',
            'food_count' => 2, 'constituent_count' => 2, 'value_count' => 3, 'basis_grams' => 100, 'file_checksums' => json_encode($hashes),
        ]);
        $group = DB::table('nutrition_food_groups')->insertGetId([
            'dataset_id' => $dataset, 'source_code' => '01', 'source_path' => '01', 'depth' => 1,
            'name_fr' => 'Groupe fictif', 'name_en' => 'Fictional group',
        ]);
        $protein = DB::table('nutrition_constituents')->insertGetId([
            'dataset_id' => $dataset, 'source_code' => '25000', 'name_fr' => 'Protéines', 'name_en' => 'Protein', 'unit' => 'g', 'key_nutrient' => true,
        ]);
        $vitamin = DB::table('nutrition_constituents')->insertGetId([
            'dataset_id' => $dataset, 'source_code' => '54101', 'name_fr' => 'Vitamine K1', 'name_en' => 'Vitamin K1', 'unit' => 'µg', 'key_nutrient' => false,
        ]);
        $food = DB::table('nutrition_foods')->insertGetId([
            'dataset_id' => $dataset, 'food_group_id' => $group, 'source_code' => '900001',
            'name_fr' => 'Épinards fictifs', 'name_en' => 'Fictional spinach', 'search_fr' => 'epinards fictifs', 'search_en' => 'fictional spinach',
        ]);
        $other = DB::table('nutrition_foods')->insertGetId([
            'dataset_id' => $dataset, 'food_group_id' => $group, 'source_code' => '900002',
            'name_fr' => 'Avoine fictive', 'name_en' => 'Fictional oat', 'search_fr' => 'avoine fictive', 'search_en' => 'fictional oat',
        ]);
        DB::table('nutrition_food_values')->insert([
            ['dataset_id' => $dataset, 'food_id' => $food, 'constituent_id' => $protein, 'status' => 'quantified', 'amount_scaled' => 3120000000],
            ['dataset_id' => $dataset, 'food_id' => $other, 'constituent_id' => $protein, 'status' => 'trace', 'amount_scaled' => null],
            ['dataset_id' => $dataset, 'food_id' => $food, 'constituent_id' => $vitamin, 'status' => 'missing', 'amount_scaled' => null],
        ]);

        return [$dataset, $food, $other];
    }

    private function match(array &$payload, ?int $food, ?string $grams, int $index = 0): void
    {
        $ingredient = $payload['plan']['meal_days'][0]['meals'][0]['ingredients'][$index]['_id'];
        $payload['matches'][$ingredient] = ['food_id' => $food, 'grams' => $grams, 'amount_text' => 'One bowl'];
    }

    public function test_confirmation_approves_a_plan_without_optional_title_or_goals(): void
    {
        $input = $this->payload();
        $input['plan']['plan_title'] = null;
        $input['plan']['primary_goals'] = null;
        $input['goal_ids'] = [];

        $saved = $this->postJson($this->saveUrl(), $input)->assertOk();
        $plan = NutritionPlan::where('public_id', $input['public_id'])->firstOrFail();

        $this->assertSame(0, $plan->goals()->count());
        $this->assertSame('Nutrition Plan', $plan->content['plan_title']);
        $this->get('/en/nutritionist/nutrition-plans/'.$plan->public_id)
            ->assertOk()
            ->assertSee('data-plan-approve', false)
            ->assertSee('data-stored-approve-modal', false)
            ->assertSee('Save and approve plan')
            ->assertDontSee('data-plan-reviewed-all', false);

        $this->postJson('/en/nutritionist/nutrition-plans/'.$plan->public_id.'/approve', [
            'version' => $saved->json('snapshot.version'),
            'confirmed' => 1,
        ])->assertOk()->assertJsonPath('message', __('stored_plan.approved'));

        $this->assertSame('approved', $plan->fresh()->status);
    }

    public function test_manual_matches_preview_persistence_coverage_and_edits(): void
    {
        [, $food, $other] = $this->referenceCatalog('2098', true);
        $this->getJson('/fr/nutritionist/nutrition-plans/food-search?q=epinards')->assertOk()
            ->assertJsonPath('results.0.food_id', $food)->assertJsonPath('results.0.label', 'Épinards fictifs');
        $input = $this->payload();
        $input['plan']['meal_days'][0]['meals'][0]['ingredients'][] = ['_id' => (string) Str::uuid(), 'name' => 'Unmatched ingredient', 'amount' => null, 'unit' => null];
        $this->match($input, $food, '150,000');
        $preview = str_replace('/save', '/composition', $this->saveUrl());
        $this->postJson($preview, $input)->assertOk()->assertSee('4.68 g')->assertSee('Partial')->assertSee('Unavailable');
        $this->assertDatabaseCount('nutrition_plans', 0);
        $this->postJson($this->saveUrl(), $input)->assertOk();
        $record = NutritionPlan::where('public_id', $input['public_id'])->firstOrFail();
        $ingredient = NutritionPlanIngredient::firstOrFail();
        $this->assertSame('150.000', $ingredient->quantity_grams);
        $this->assertSame('One bowl', $ingredient->amount_text);
        $this->assertSame('manual_search', $ingredient->matching_method);

        $input['version'] = $record->version;
        $this->match($input, $food, '0');
        $this->postJson($this->saveUrl(), $input)->assertUnprocessable();
        $this->match($input, $food, '1e2');
        $this->postJson($this->saveUrl(), $input)->assertUnprocessable();
        $this->match($input, $food, '100');
        $this->match($input, $other, '80', 1);
        $this->postJson($this->saveUrl(), $input)->assertOk();
        $summary = app(PlanNutrition::class)->draft($record->fresh());
        $this->assertSame(2, $summary['matched']);
        $this->assertSame('3.12', $summary['releases'][0]['totals'][0]['known_total']);
        $this->assertSame('3.12', $summary['days'][0]['summary']['releases'][0]['totals'][0]['known_total']);
        $this->assertSame('partial', $summary['releases'][0]['totals'][0]['coverage']);

        $input['version']++;
        $this->match($input, $other, '100');
        $this->match($input, null, null, 1);
        $this->postJson($this->saveUrl(), $input)->assertOk();
        $this->assertSame($other, $ingredient->fresh()->nutrition_food_id);
        $this->assertSame('not_available', app(PlanNutrition::class)->draft($record->fresh())['coverage']);
        $this->assertDatabaseHas('audit_events', ['action' => 'nutrition.ingredient_match_set', 'metadata' => null]);
        $this->assertDatabaseHas('audit_events', ['action' => 'nutrition.quantity_changed', 'metadata' => null]);
        $this->assertDatabaseHas('audit_events', ['action' => 'nutrition.ingredient_match_removed', 'metadata' => null]);
        Http::assertNothingSent();
    }

    public function test_approved_snapshot_pins_release_and_limits_patient_projection(): void
    {
        [$dataset, $food] = $this->referenceCatalog('2098', true);
        [$next, $nextFood] = $this->referenceCatalog('2099', false);
        $input = $this->payload();
        $this->match($input, $nextFood, '100');
        $this->postJson($this->saveUrl(), $input)->assertUnprocessable();
        $this->match($input, $food, '100');
        $this->postJson($this->saveUrl(), $input)->assertOk();
        $plan = NutritionPlan::where('public_id', $input['public_id'])->firstOrFail();
        $draft = $this->savePlan();
        $plan = $this->approve($plan);
        $snapshot = $plan->nutritionSnapshots()->firstOrFail();
        $this->assertSame(NutritionCalculator::ENGINE_VERSION, $snapshot->engine_version);
        $this->assertSame($dataset, $snapshot->payload['datasets'][0]['dataset_id']);
        $this->assertSame(DB::table('nutrition_datasets')->where('id', $dataset)->value('source_checksum'), $snapshot->payload['datasets'][0]['checksum']);
        $this->assertSame('100.000', $snapshot->payload['ingredients'][0]['grams']);
        $this->assertSame('900001', $snapshot->payload['ingredients'][0]['food_code']);
        $this->assertSame(app(PlanNutrition::class)->hash($snapshot), $snapshot->snapshot_hash);
        $this->assertDatabaseHas('audit_events', ['action' => 'nutrition.snapshot_created', 'metadata' => null]);

        DB::table('nutrition_datasets')->where('id', $dataset)->update(['active_source' => null]);
        DB::table('nutrition_datasets')->where('id', $next)->update(['active_source' => 'ciqual']);
        $this->getJson('/en/nutritionist/nutrition-plans/food-search?q=900001')->assertOk()->assertJsonPath('results.0.food_id', $nextFood);
        $this->get('/en/nutritionist/nutrition-plans/'.$plan->public_id)->assertOk()->assertSee('Ciqual 2098')->assertSee('Vitamin K1')->assertDontSee('Ciqual 2099');
        $this->artisan('nutrition:snapshots-check')->expectsOutput('hash mismatches: 0')->assertSuccessful();
        $this->postJson($this->saveUrl(), array_replace($input, ['version' => $plan->version]))->assertConflict();
        $this->post('/en/nutritionist/nutrition-plans/'.$plan->public_id.'/approve', ['version' => $plan->version, 'confirmed' => 1])->assertConflict();
        $this->assertDatabaseCount('nutrition_plan_snapshots', 1);
        $draftInput = app(NutritionPlanStore::class)->snapshot($draft);
        $this->match($draftInput, $nextFood, '100');
        $this->postJson($this->saveUrl(), $draftInput)->assertOk();
        $this->assertSame('2099', app(PlanNutrition::class)->draft($draft->fresh())['releases'][0]['version']);

        $legacy = $this->savePlan();
        // Simulate a pre-migration approval without running the new approval service.
        DB::table('nutrition_plans')->where('id', $legacy->id)->update([
            'status' => 'approved', 'approved_at' => now(), 'starts_on' => now()->toDateString(),
        ]);
        $this->get('/en/nutritionist/nutrition-plans/'.$legacy->public_id)->assertOk()->assertSee('Food composition is unavailable for this plan version');

        $patient = User::create(['name' => 'Fictional portal patient', 'email' => 'nutrition-fixture@example.test', 'password' => 'isolated-test-password']);
        $this->patient->forceFill(['user_id' => $patient->id, 'portal_status' => 'active'])->save();
        session()->forget(['password_hash_web', 'current_practice_id']);
        $this->actingAs($patient);
        $this->get('/en/patient/plans/'.$plan->public_id)->assertOk()->assertSee('3.12 g')->assertSee('Ciqual 2098')
            ->assertSee('Some nutrient values are unavailable')->assertDontSee('Vitamin K1')->assertDontSee('PRIVATE-NOTE');
        $this->get('/en/patient/plans/'.$draft->public_id)->assertNotFound();
        $this->get('/en/patient/plans/'.$legacy->public_id)->assertOk()->assertSee('Food composition is unavailable for this plan version');
        $this->postJson($this->saveUrl(), $input)->assertForbidden();

        $snapshot->payload = [];
        $this->expectException(\LogicException::class);
        $snapshot->save();
    }

    public function test_snapshot_audit_failure_rolls_back_approval_and_integrity_command_detects_tampering(): void
    {
        [, $food] = $this->referenceCatalog('2098', true);
        $input = $this->payload();
        $this->match($input, $food, '100');
        $this->postJson($this->saveUrl(), $input)->assertOk();
        $plan = NutritionPlan::where('public_id', $input['public_id'])->firstOrFail();
        $audit = app(AuditLogger::class);
        $this->mock(AuditLogger::class, function ($mock) {
            $mock->shouldReceive('record')->withArgs(fn ($action) => $action === 'nutrition.snapshot_created')->andThrow(new AuditStorageException);
            $mock->shouldReceive('record')->byDefault();
        });
        $this->post('/en/nutritionist/nutrition-plans/'.$plan->public_id.'/approve', ['version' => $plan->version, 'confirmed' => 1])->assertStatus(503);
        $this->assertSame('draft', $plan->fresh()->status);
        $this->assertDatabaseCount('nutrition_plan_snapshots', 0);
        $this->assertDatabaseCount('nutrition_plan_snapshot_foods', 0);
        $this->app->instance(AuditLogger::class, $audit);
        $plan = $this->approve($plan);
        $this->assertDatabaseCount('nutrition_plan_snapshot_foods', 1);
        DB::table('nutrition_plan_snapshots')->update(['snapshot_hash' => str_repeat('0', 64)]);
        $this->artisan('nutrition:snapshots-check')->expectsOutput('hash mismatches: 1')->assertFailed();
        $this->assertNull(app(PlanNutrition::class)->approved($plan));
    }

    public function test_normalized_save_reload_stable_identity_review_and_read_only()
    {
        $plan = $this->savePlan();
        foreach (['nutrition_plans', 'nutrition_plan_days', 'nutrition_plan_meals', 'nutrition_plan_ingredients', 'nutrition_goals'] as $table) {
            $this->assertDatabaseCount($table, 1);
        }$meal = $plan->meals->first();
        $input = app(NutritionPlanStore::class)->snapshot($plan);
        $input['plan']['meal_days'][0]['meals'][0]['title'] = 'Edited oats';
        $this->postJson($this->saveUrl(), $input)->assertOk();
        $this->assertSame($meal->id, $plan->fresh()->meals->first()->id);
        $this->assertDatabaseCount('nutrition_plan_meals', 1);
        foreach (['en', 'fr'] as $locale) {
            $this->get('/'.$locale.'/nutritionist/nutrition-plans/'.$plan->public_id)->assertOk()->assertSee('Edited oats');
        }$plan = $this->approve($plan->fresh());
        $this->assertSame('approved', $plan->status);
        $this->get('/en/nutritionist/nutrition-plans/'.$plan->public_id)->assertOk()->assertSee('Approved plans are read-only.');
        $this->postJson($this->saveUrl(), app(NutritionPlanStore::class)->snapshot($plan))->assertConflict();
    }

    public function test_checkins_reload_upsert_and_previsit_use_real_rows()
    {
        $plan = $this->approve($this->savePlan());
        $data = $this->checkin($plan);
        $this->post($this->engagementUrl($plan), $data)->assertRedirect();
        $this->get($this->engagementUrl($plan))->assertOk()->assertSee('Fictional daily note')->assertSee('Fictional comment')->assertDontSee('PRIVATE-NOTE')->assertDontSee('PRIVATE-UNCERTAINTY');
        $ids = [];
        foreach (['meal_check_ins', 'goal_check_ins', 'daily_check_ins'] as $t) {
            $ids[$t] = DB::table($t)->value('id');
        }$data['daily']['note'] = 'Updated daily';
        $data['meals'][0]['note'] = 'Updated meal';
        $data['goals'][0]['status'] = 'on_track';
        $this->post($this->engagementUrl($plan), $data)->assertRedirect();
        foreach ($ids as $t => $id) {
            $this->assertDatabaseCount($t, 1);
            $this->assertSame($id, DB::table($t)->value('id'));
        }$this->get('/en/nutritionist/patients/'.$this->patient->public_id)->assertOk()->assertSee('Pre-Visit Brief')->assertSee('Updated daily')->assertSee('Updated meal');
        foreach (['en', 'fr'] as $l) {
            $this->get(str_replace('/en/', '/'.$l.'/', $this->engagementUrl($plan)))->assertOk();
        }
    }

    public function test_stale_version_and_unreviewed_approval_are_rejected()
    {
        $plan = $this->savePlan();
        $input = app(NutritionPlanStore::class)->snapshot($plan);
        $input['states'][0][0]['reviewed'] = false;
        $this->postJson($this->saveUrl(), $input)->assertOk();
        $this->postJson($this->saveUrl(), $input)->assertConflict();
        $this->postJson('/en/nutritionist/nutrition-plans/'.$plan->public_id.'/approve', ['version' => $plan->fresh()->version, 'confirmed' => 1])->assertUnprocessable();
        $this->get($this->engagementUrl($plan))->assertNotFound();
    }

    public function test_patient_day_goal_and_practice_ownership_are_enforced()
    {
        $first = $this->approve($this->savePlan());
        $second = $this->approve($this->savePlan());
        $data = $this->checkin($first);
        $data['meals'][0]['id'] = $second->meals->first()->public_id;
        $this->postJson($this->engagementUrl($first), $data)->assertUnprocessable();
        $data = $this->checkin($first);
        $data['goals'][0]['id'] = $second->goals->first()->public_id;
        $this->postJson($this->engagementUrl($first), $data)->assertUnprocessable();
        $this->assertDatabaseCount('meal_check_ins', 0);
        $other = Patient::factory()->create();
        $this->get($this->engagementUrl($first, $other))->assertNotFound();
        $this->get('/en/nutritionist/nutrition-plans/'.Str::uuid())->assertNotFound();
        $data = $this->checkin($first);
        $data['date'] = now()->addDay()->toDateString();
        $this->postJson($this->engagementUrl($first), $data)->assertUnprocessable();
        $draft = $this->savePlan();
        $payload = app(NutritionPlanStore::class)->snapshot($draft);
        $payload['plan']['meal_days'][0]['meals'][0]['_id'] = $first->meals->first()->public_id;
        $this->postJson($this->saveUrl(), $payload)->assertUnprocessable();
    }

    public function test_atomic_failure_rolls_back_plan_children_in_sqlite()
    {
        $input = $this->payload();
        $before = DB::table('nutrition_plans')->count();
        NutritionPlanIngredient::creating(function () {
            throw new \RuntimeException('isolated failure');
        });
        try {
            $this->postJson($this->saveUrl(), $input)->assertStatus(500);
        } finally {
            NutritionPlanIngredient::flushEventListeners();
        }$this->assertSame($before, DB::table('nutrition_plans')->count());
        $this->assertDatabaseCount('nutrition_plan_days', 0);
        $this->assertDatabaseCount('nutrition_plan_meals', 0);
    }

    public function test_composite_foreign_keys_block_cross_patient_meals_checkins_and_goals()
    {
        $plan = $this->approve($this->savePlan());
        $other = Patient::factory()->create();
        foreach ([['nutrition_plan_meals', 'id', $plan->meals->first()->id], ['meal_check_ins', 'id', null], ['goal_check_ins', 'id', null]] as [$table,$key,$id]) {
            try {
                DB::transaction(function () use ($table, $id, $plan, $other) {
                    if ($id) {
                        DB::table($table)->where('id', $id)->update(['practice_id' => $other->practice_id, 'patient_id' => $other->id]);
                    } else {
                        DB::table($table)->insert(['practice_id' => $plan->practice_id, 'patient_id' => $other->id, 'nutrition_plan_id' => $plan->id, 'check_in_date' => now()->toDateString(), 'status' => 'completed', ($table === 'meal_check_ins' ? 'nutrition_plan_meal_id' : 'nutrition_goal_id') => ($table === 'meal_check_ins' ? $plan->meals->first()->id : $plan->goals->first()->id)]);
                    }
                });
                $this->fail('Foreign key accepted unrelated owner');
            } catch (QueryException $e) {
                $this->assertStringContainsString('FOREIGN KEY', $e->getMessage());
            }
        }
    }

    public function test_development_route_fails_closed_in_production()
    {
        $plan = $this->approve($this->savePlan());
        $this->productionConfiguration();
        $this->get($this->engagementUrl($plan))->assertNotFound();
    }
    public function test_generation_uses_stored_reviewed_source_and_never_autosaves(): void
    {
        config(['voice-poc.api_key'=>'test-key']);
        $draft=app(NutritionPlanStore::class)->cleanPlan($this->payload()['plan']);
        $draft['field_evidence']=array_fill_keys(NutritionPlanService::FIELDS,[]);
        Http::fake(['api.openai.com/*'=>Http::response(['status'=>'completed','output'=>[['type'=>'message','content'=>[['type'=>'output_text','text'=>json_encode($draft)]]]]])]);
        $this->postJson(str_replace('/save','/generate',$this->saveUrl()),['days'=>1,'detail'=>'simple','plan_locale'=>'en','consent'=>true,'fictional_consent'=>true,'transcript'=>'BROWSER-UNTRUSTED-SOURCE','reviewed_consultation'=>['format'=>'general','fields'=>['nutrition_goals'=>'BROWSER-UNTRUSTED-SOURCE']]])->assertOk()->assertJsonPath('generation_state','draft');
        Http::assertSent(fn($request)=>str_contains($request->body(),'Regular breakfast')&&!str_contains($request->body(),'BROWSER-UNTRUSTED-SOURCE'));
        $this->assertDatabaseCount('nutrition_plans',0);
    }

    public function test_unrelated_practice_plan_cannot_be_opened_or_saved(): void
    {
        $consultation=Consultation::factory()->create();
        $other=new NutritionPlan(['content'=>[],'locale'=>'en','patient_visible_notes'=>false]);
        $other->forceFill(['practice_id'=>$consultation->practice_id,'patient_id'=>$consultation->patient_id,'consultation_id'=>$consultation->id,'practitioner_id'=>$consultation->practitioner_id])->save();
        $this->get('/en/nutritionist/nutrition-plans/'.$other->public_id)->assertNotFound();
        $data=$this->payload();$data['public_id']=$other->public_id;$data['version']=1;
        $this->postJson($this->saveUrl(),$data)->assertNotFound();
    }
}
