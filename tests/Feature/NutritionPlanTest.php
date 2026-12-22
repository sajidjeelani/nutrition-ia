<?php

namespace Tests\Feature;

use App\Services\AI\ConsultationDocumentationService;
use App\Services\AI\NutritionPlanService;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NutritionPlanTest extends TestCase
{
    private const URL = '/en/previews/nutritionist/consultations/lea-martin-1/nutrition-plan';
    private const GOAL = 'Have breakfast every day with a protein source.';

    protected function setUp(): void
    {
        parent::setUp();
        config(['voice-poc.api_key' => 'private-test-key', 'voice-poc.extraction_model' => 'private-test-model', 'cache.default' => 'array']);
        Http::preventStrayRequests();
    }

    private function input(array $fields = [], int $days = 1): array
    {
        return ['consent' => true, 'fictional_consent' => true, 'reviewed' => true,
            'reviewed_consultation' => ['format' => 'general', 'fields' => array_replace(array_fill_keys(ConsultationDocumentationService::SECTIONS, null), ['nutrition_goals' => self::GOAL], $fields)],
            'transcript' => 'Fictional supporting transcript with older wording.', 'context' => '', 'instructions' => 'Quick preparation for work days.', 'include_context' => false, 'days' => $days, 'detail' => 'simple'];
    }

    private function meal(string $ingredient = 'oats'): array
    {
        return ['meal_type' => 'breakfast', 'title' => 'Breakfast option', 'description' => null,
            'ingredients' => [['name' => $ingredient, 'amount' => null, 'unit' => null]], 'portion_guidance' => null, 'preparation_steps' => [],
            'nutrition' => array_fill_keys(['calories_kcal', 'protein_g', 'carbohydrate_g', 'fat_g', 'fibre_g', 'source'], null),
            'notes' => null, 'evidence' => [['source' => 'reviewed', 'quote' => self::GOAL]]];
    }

    private function draft(string $ingredient = 'oats'): array
    {
        $draft = array_fill_keys(NutritionPlanService::FIELDS, null);
        $draft['plan_title'] = 'Breakfast support'; $draft['primary_goals'] = self::GOAL;
        $draft['meal_days'] = [['day' => 1, 'meals' => [$this->meal($ingredient)]]];
        $draft['field_evidence'] = array_fill_keys(NutritionPlanService::FIELDS, []);
        foreach (['plan_title', 'primary_goals'] as $key) $draft['field_evidence'][$key] = [['source' => 'reviewed', 'quote' => self::GOAL]];
        return $draft;
    }

    private function fake(array $draft, int $status = 200): void
    {
        Http::swap(new Factory); Http::preventStrayRequests();
        Http::fake(['api.openai.com/v1/responses' => Http::response(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode($draft)]]]]], $status)]);
    }

    public function test_reviewed_edits_take_priority_and_one_request_returns_only_safe_draft_without_database(): void
    {
        DB::shouldReceive('connection')->never(); $this->fake($this->draft());
        $response = $this->postJson(self::URL, $this->input())->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('plan.primary_goals', self::GOAL)->assertJsonPath('plan.dietary_preferences', null)
            ->assertJsonPath('plan.allergies_and_intolerances', null)->assertJsonPath('plan.meal_days.0.meals.0.nutrition.calories_kcal', null)
            ->assertJsonPath('review_flags', [])->assertJsonPath('generation_state', 'draft');
        $this->assertSame(['plan', 'review_flags', 'warnings', 'generation_state'], array_keys($response->json()));
        $response->assertDontSee('private-test-key')->assertDontSee('private-test-model')->assertDontSee('field_evidence');
        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            $source = json_decode($request['input'][0]['content'][0]['text'], true);
            return $request['store'] === false && $request['text']['format']['strict'] === true
                && $source['reviewed_consultation']['fields']['nutrition_goals'] === self::GOAL
                && $source['evidence_sources']['transcript'] === 'Fictional supporting transcript with older wording.'
                && str_contains($request['instructions'], 'OVERRIDE conflicting transcript');
        });
    }

    public function test_explicit_peanut_allergy_flags_peanut_ingredient_without_silently_removing_it(): void
    {
        $this->fake($this->draft('peanuts'));
        $this->postJson(self::URL, $this->input(['allergies_and_intolerances' => 'Patient is allergic to peanuts.']))->assertOk()
            ->assertJsonPath('plan.allergies_and_intolerances', 'Patient is allergic to peanuts.')
            ->assertJsonPath('plan.meal_days.0.meals.0.ingredients.0.name', 'peanuts')->assertJsonPath('review_flags.0.reasons.0', 'restriction');
    }

    public function test_transcript_only_food_request_keeps_complete_options_for_each_named_meal(): void
    {
        $transcript = 'I eat breakfast, lunch, and dinner. Please suggest food ideas for these meals.';
        $draft = array_fill_keys(NutritionPlanService::FIELDS, null);
        $draft['meal_days'] = [['day' => 1, 'meals' => array_map(function (string $type) use ($transcript) {
            $meal = $this->meal();
            $meal['meal_type'] = $type;
            $meal['title'] = ucfirst($type).' option';
            $meal['evidence'] = [['source' => 'transcript', 'quote' => $transcript]];
            return $meal;
        }, ['breakfast', 'lunch', 'dinner'])]];
        $draft['field_evidence'] = array_fill_keys(NutritionPlanService::FIELDS, []);
        $this->fake($draft);

        $result = app(NutritionPlanService::class)->generate([
            'reviewed_consultation' => ['format' => 'transcript', 'fields' => []],
            'transcript' => $transcript,
            'days' => 1,
            'detail' => 'simple',
        ], [], 'en');

        $this->assertSame(['breakfast', 'lunch', 'dinner'], array_column($result['plan']['meal_days'][0]['meals'], 'meal_type'));
        $this->assertSame([], $result['review_flags']);
        Http::assertSent(fn ($request) => str_contains($request['instructions'], 'one optional, concrete food idea for EACH'));
    }

    public function test_explicit_vegetarian_constraint_is_preserved_and_animal_ingredient_flagged(): void
    {
        $this->fake($this->draft('chicken'));
        $this->postJson(self::URL, $this->input(['food_preferences' => 'Vegetarian.']))->assertOk()
            ->assertJsonPath('plan.dietary_preferences', 'Vegetarian.')->assertJsonPath('review_flags.0.reasons.0', 'preference');
    }

    public function test_unsupplied_preferences_and_allergies_cannot_be_invented_by_output(): void
    {
        $draft = $this->draft(); $draft['dietary_preferences'] = 'Halal'; $draft['allergies_and_intolerances'] = 'Milk allergy';
        foreach (['dietary_preferences', 'allergies_and_intolerances'] as $field) $draft['field_evidence'][$field] = [['source' => 'reviewed', 'quote' => self::GOAL]];
        $this->fake($draft);
        $this->postJson(self::URL, $this->input())->assertOk()->assertJsonPath('plan.dietary_preferences', null)->assertJsonPath('plan.allergies_and_intolerances', null);
    }

    public function test_model_nutrition_numbers_extra_keys_and_unbounded_arrays_are_rejected_safely(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        foreach (['numbers', 'keys', 'ingredients', 'unit', 'evidence', 'empty_meal'] as $case) {
            $draft = $this->draft();
            if ($case === 'numbers') $draft['meal_days'][0]['meals'][0]['nutrition']['calories_kcal'] = 1500;
            if ($case === 'keys') $draft['diagnosis'] = 'unsupported';
            if ($case === 'ingredients') $draft['meal_days'][0]['meals'][0]['ingredients'] = array_fill(0, 21, ['name' => 'oats', 'amount' => null, 'unit' => null]);
            if ($case === 'unit') $draft['meal_days'][0]['meals'][0]['ingredients'][0]['unit'] = 'unbounded';
            if ($case === 'evidence') $draft['meal_days'][0]['meals'][0]['evidence'][0]['extra'] = 'unsupported';
            if ($case === 'empty_meal') { $draft['meal_days'][0]['meals'][0]['title'] = null; $draft['meal_days'][0]['meals'][0]['ingredients'] = []; }
            $this->fake($draft);$this->postJson(self::URL, $this->input())->assertStatus(503)->assertJsonPath('generation_state', 'error')->assertDontSee('1500')->assertDontSee('unsupported');
            Http::assertSentCount(1);
        }
    }

    public function test_unsupported_portions_are_cleared_and_flagged_and_fabricated_quotes_are_not_displayed(): void
    {
        $draft=$this->draft();$draft['meal_days'][0]['meals'][0]['ingredients'][0]['amount']=40;$draft['meal_days'][0]['meals'][0]['ingredients'][0]['unit']='g';
        $draft['meal_days'][0]['meals'][0]['evidence']=[['source'=>'reviewed','quote'=>'Fabricated source quote.']];$this->fake($draft);
        $this->postJson(self::URL,$this->input())->assertOk()->assertJsonPath('plan.meal_days.0.meals.0.ingredients.0.amount',null)
            ->assertJsonPath('plan.meal_days.0.meals.0.evidence',[])->assertJsonPath('review_flags.0.reasons',['evidence','portion'])->assertDontSee('Fabricated source quote.');
    }

    public function test_duration_options_are_bounded_and_requests_need_review_and_consent(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        foreach ([1,3,7] as $days) {
            $this->fake($this->draft());$this->postJson(self::URL,$this->input(days:$days))->assertOk();
            Http::assertSent(fn($request)=>$request['text']['format']['schema']['properties']['meal_days']['maxItems']===$days);
        }
        foreach ([['days'=>2],['days'=>8],['reviewed'=>false],['consent'=>false],['fictional_consent'=>false],['reviewed_consultation'=>['format'=>[],'fields'=>[]]]] as $override) {
            $this->fake($this->draft());$this->postJson(self::URL,array_replace($this->input(),$override))->assertStatus(422);Http::assertNothingSent();
        }
    }

    public function test_single_meal_regeneration_sends_current_constraints_and_only_one_request(): void
    {
        $this->fake(['meal'=>$this->meal('plain yogurt')]);$input=$this->input();$input['current_meal']=$this->meal();$input['plan_constraints']=array_fill_keys(NutritionPlanService::FIELDS,null);$input['plan_constraints']['dietary_preferences']='Vegetarian.';
        $this->postJson(self::URL.'/meal',$input)->assertOk()->assertJsonPath('plan.meal.ingredients.0.name','plain yogurt');Http::assertSentCount(1);
        Http::assertSent(function($request){$input=json_decode($request['input'][0]['content'][0]['text'],true);return $request['text']['format']['name']==='nutrition_meal_draft'&&$input['current_plan_constraints']['dietary_preferences']==='Vegetarian.'&&$input['current_meal']['meal_type']==='breakfast';});
    }

    public function test_provider_failure_has_no_automatic_retry_or_technical_leak(): void
    {
        $this->fake($this->draft(),503);$this->postJson(self::URL,$this->input())->assertStatus(503)->assertDontSee('private-test')->assertDontSee('OpenAI');Http::assertSentCount(1);
    }

    public function test_french_english_workspace_labels_match_and_plan_is_hidden_before_a_draft(): void
    {
        foreach(['fr','en'] as $locale){
            $html=$this->get('/'.$locale.'/previews/nutritionist/consultations/lea-martin-1/workspace')->assertOk()->assertSee('data-plan-entry hidden',false)->assertSee('data-plan-view hidden',false)->assertSee(trans('nutrition_plan.create',[],$locale))->assertDontSee('private-test')->getContent();
            $this->assertDoesNotMatchRegularExpression('/nutrition_plan\.[a-z_]+/',$html);
        }
        $this->assertSame(array_keys(Arr::dot(require lang_path('fr/nutrition_plan.php'))),array_keys(Arr::dot(require lang_path('en/nutrition_plan.php'))));Http::assertNothingSent();
    }
}
