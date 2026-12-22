<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Nutrition\CiqualImporter;
use App\Services\Nutrition\NutritionCalculator;
use App\Services\Nutrition\NutritionCatalog;
use Database\Seeders\DevelopmentAuthSeeder;
use Database\Seeders\DevelopmentClinicalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class CiqualTest extends TestCase
{
    use RefreshDatabase;

    private const FILES = ['alim', 'alim_grp', 'compo', 'const', 'sources'];

    private const TOOL = '/en/nutritionist/nutrition-tools';

    private string $bundle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        Http::preventStrayRequests();
        $this->bundle = storage_path('framework/testing/ciqual-'.Str::uuid());
        File::makeDirectory($this->bundle, 0755, true);
        foreach (self::FILES as $file) {
            File::copy(base_path("tests/Fixtures/Ciqual/{$file}_fixture.xml"), $this->bundle."/{$file}_fixture.xml");
        }
        $this->register();
    }

    protected function tearDown(): void
    {
        if (isset($this->bundle)) {
            foreach (glob($this->bundle.'/*.xml') as $file) {
                unlink($file);
            }
            rmdir($this->bundle);
        }
        parent::tearDown();
    }

    private function register(string $version = '2098', string $suffix = 'fixture'): void
    {
        $release = (require base_path('config/ciqual.php'))['releases']['2025'];
        $release['suffix'] = $suffix;
        $release['attribution'] = 'TEST FIXTURE — NOT CIQUAL DATA';
        $release['food_count'] = 2;
        $release['constituent_count'] = 6;
        foreach (self::FILES as $file) {
            $release['md5'][$file] = hash_file('md5', $this->bundle."/$file"."_$suffix.xml");
        }
        config(['ciqual.releases' => [$version => $release]]);
    }

    private function activeFixture(): object
    {
        app(CiqualImporter::class)->run($this->bundle, activate: true);

        return app(NutritionCatalog::class)->active();
    }

    private function change(string $kind, string $before, string $after): void
    {
        $file = $this->bundle."/{$kind}_fixture.xml";
        File::put($file, str_replace($before, $after, File::get($file), $count));
        $this->assertGreaterThan(0, $count);
    }

    public function test_dry_run_import_and_reimport_are_safe(): void
    {
        $this->artisan('nutrition:ciqual-import', ['path' => $this->bundle, '--dry-run' => true])
            ->expectsOutputToContain('validated; no database writes')->expectsOutputToContain('2; constituents: 6; composition rows: 11')->assertSuccessful();
        $this->assertDatabaseCount('nutrition_datasets', 0);
        $this->artisan('nutrition:ciqual-import', ['path' => $this->bundle])->assertSuccessful();
        $this->assertNull(app(NutritionCatalog::class)->active());
        $this->artisan('nutrition:ciqual-import', ['path' => $this->bundle, '--activate' => true])
            ->expectsOutputToContain('already imported')->assertSuccessful();
        $this->artisan('nutrition:ciqual-check')->expectsOutputToContain('11 values, 0 broken references')->assertSuccessful();
        $this->assertDatabaseCount('nutrition_datasets', 1);
        $this->assertDatabaseCount('nutrition_foods', 2);
        $this->assertDatabaseCount('nutrition_food_groups', 3);
        $this->assertDatabaseHas('nutrition_food_groups', ['source_path' => '01/0102/010203', 'depth' => 3]);
        $this->assertDatabaseHas('nutrition_food_values', ['raw_value' => '3,12', 'amount_scaled' => 3120000000, 'raw_min' => '1,1', 'source_confidence' => 'C', 'source_code' => '1']);
        $this->assertDatabaseHas('nutrition_food_values', ['status' => 'less_than', 'amount_scaled' => null, 'upper_bound_scaled' => 10000000]);
        $this->assertDatabaseHas('nutrition_food_values', ['status' => 'missing', 'raw_value' => '-', 'amount_scaled' => null]);
        $this->assertDatabaseHas('nutrition_food_values', ['status' => 'trace', 'amount_scaled' => null]);
    }

    public function test_catalog_import_handles_ciqual_2025_source_exceptions(): void
    {
        $this->change('alim', '<alim_grp_code>01</alim_grp_code><alim_ssgrp_code>0102</alim_ssgrp_code><alim_ssssgrp_code/>', '<alim_grp_code>00</alim_grp_code><alim_ssgrp_code>0000</alim_ssgrp_code><alim_ssssgrp_code>000000</alim_ssssgrp_code>');
        $this->change('const', '<const_code>6</const_code><const_nom_fr>Vitamine K (µg/100 g)</const_nom_fr><const_nom_eng>Vitamin K (µg/100 g)</const_nom_eng>', '<const_code>51104</const_code><const_nom_fr>Activité vitaminique A, équivalents rétinol (µg/100 g)</const_nom_fr><const_nom_eng>Vitamin A activity, retinol equivalent (µg/100mg)</const_nom_eng>');
        $this->change('compo', '<const_code>6</const_code>', '<const_code>51104</const_code>');
        $this->change('sources', '<ref_citation>Synthetic fixture reference.</ref_citation>', '<ref_citation/>');
        $this->register();

        $this->activeFixture();

        $unclassified = DB::table('nutrition_food_groups')->where('source_path', '00/0000/000000')->value('id');
        $this->assertNotNull($unclassified);
        $this->assertDatabaseHas('nutrition_foods', ['source_code' => '900002', 'food_group_id' => $unclassified]);
        $this->assertDatabaseHas('nutrition_constituents', [
            'source_code' => '51104',
            'name_en' => 'Vitamin A activity, retinol equivalent (µg/100 g)',
            'unit' => 'µg',
        ]);
        $this->assertDatabaseHas('nutrition_sources', ['source_code' => '1', 'citation' => '']);
        $this->artisan('nutrition:ciqual-check')->assertSuccessful();
    }

    public function test_official_manifest_and_imported_checksum_are_both_enforced(): void
    {
        $dataset = $this->activeFixture();
        $this->change('compo', '3,12', '3,13');
        $this->artisan('nutrition:ciqual-import', ['path' => $this->bundle, '--dry-run' => true])
            ->expectsOutputToContain('Official manifest checksum mismatch')->assertFailed();
        $this->register();
        $this->artisan('nutrition:ciqual-import', ['path' => $this->bundle])
            ->expectsOutputToContain('different checksum')->assertFailed();
        $this->assertDatabaseHas('nutrition_datasets', ['id' => $dataset->id, 'source_checksum' => $dataset->source_checksum]);
        $this->assertDatabaseHas('nutrition_food_values', ['raw_value' => '3,12']);
    }

    #[DataProvider('invalidSources')]
    public function test_invalid_release_is_rejected_without_partial_reference_rows(string $kind, string $before, string $after, string $error): void
    {
        $this->change($kind, $before, $after);
        $this->register();
        $this->artisan('nutrition:ciqual-import', ['path' => $this->bundle, '--dry-run' => true])->expectsOutputToContain($error)->assertFailed();
        $this->artisan('nutrition:ciqual-import', ['path' => $this->bundle])->expectsOutputToContain($error)->assertFailed();
        foreach (['datasets', 'food_groups', 'foods', 'constituents', 'sources', 'food_values'] as $table) {
            $this->assertDatabaseCount('nutrition_'.$table, 0);
        }
    }

    public static function invalidSources(): array
    {
        return [
            'duplicate food' => ['alim', '<alim_code>900002', '<alim_code>900001', 'Duplicate identity'],
            'duplicate constituent' => ['const', '<const_code>2', '<const_code>1', 'Duplicate identity'],
            'missing group' => ['alim', '<alim_ssgrp_code>0102', '<alim_ssgrp_code>0101', 'unknown group path'],
            'value unknown food' => ['compo', '<alim_code>900002', '<alim_code>999999', 'Unknown food or constituent'],
            'value unknown source' => ['compo', '<source_code>1', '<source_code>3', 'Unknown composition source'],
            'invalid composition' => ['compo', '<teneur>125', '<teneur>1,2,5', 'Invalid composition number'],
            'duplicate pair' => ['compo', '<const_code>5</const_code><teneur>125', '<const_code>4</const_code><teneur>125', 'Duplicate food/constituent pair'],
            'malformed XML' => ['compo', '</dataroot>', '</wrong>', 'Malformed or empty CIQUAL XML'],
        ];
    }

    public function test_quantities_and_completeness_are_exact_with_official_units_unchanged(): void
    {
        $dataset = $this->activeFixture();
        $calculator = app(NutritionCalculator::class);
        foreach (['100' => '3.12', '50' => '1.56', '250' => '7.8', '0,001' => '0.0000312'] as $grams => $expected) {
            $result = $calculator->calculate($dataset->id, [['food' => '900001', 'grams' => (string) $grams]]);
            $this->assertSame('2098', $result['version']);
            $this->assertSame($dataset->source_checksum, $result['checksum']);
            $this->assertSame($expected, collect($result['totals'])->firstWhere('source_code', '1')['known_total']);
        }
        $result = $calculator->calculate($dataset->id, [
            ['food' => '900001', 'grams' => '50'], ['food' => '900002', 'grams' => '150'],
        ]);
        $totals = collect($result['totals'])->keyBy('source_code');
        $this->assertSame('9.36', $totals['1']['known_total']);
        $this->assertSame('complete', $totals['1']['completeness']);
        $this->assertSame('0', $totals['2']['known_total']);
        $this->assertSame('partial', $totals['2']['completeness']);
        $this->assertSame(1, $totals['2']['missing_food_count']);
        $this->assertNull($totals['3']['known_total']);
        $this->assertSame('not_available', $totals['3']['completeness']);
        $this->assertSame('58', $totals['4']['known_total']);
        $this->assertSame('kcal', $totals['4']['unit']);
        $this->assertSame('241', $totals['5']['known_total']);
        $this->assertSame('kJ', $totals['5']['unit']);
        $this->assertSame('5.375', $totals['6']['known_total']);
        $this->assertSame('partial', $totals['6']['completeness']);
    }

    public function test_activation_pins_old_calculations_and_keeps_food_details_readable(): void
    {
        $old = $this->activeFixture();
        $ingredients = [['food' => '900001', 'grams' => '100']];
        $calculator = app(NutritionCalculator::class);
        $snapshot = $calculator->calculate($old->id, $ingredients);
        $this->change('compo', '3,12', '9,99');
        $this->register('2099');
        $this->activeFixture();
        $catalog = app(NutritionCatalog::class);
        $this->assertSame('2099', $catalog->active()->version);
        $this->assertSame('Épinards', $catalog->selectedFoods($old->id, ['900001'])['900001']->name_fr);
        $this->assertSame($snapshot, $calculator->calculate($old->id, $ingredients));
        $this->assertSame('9.99', collect($calculator->calculate($catalog->active()->id, $ingredients)['totals'])->firstWhere('source_code', '1')['known_total']);
        $this->assertSame(1, DB::table('nutrition_datasets')->whereNotNull('active_source')->count());
    }

    public function test_search_ranks_french_exact_first_and_is_bounded_and_accent_friendly(): void
    {
        $dataset = $this->activeFixture();
        $catalog = app(NutritionCatalog::class);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $results = $catalog->search($dataset->id, 'EPINARDS');
        $this->assertCount(1, DB::getQueryLog());
        $this->assertSame(['900001', '900002'], $results->pluck('source_code')->all());
        $this->assertSame('Feuilles fraîches', $results->first()->group_fr);
        $this->assertCount(2, $catalog->search($dataset->id, 'épin'));
        $this->assertCount(1, $catalog->search($dataset->id, 'cuits epin'));
        $this->assertCount(1, $catalog->search($dataset->id, 'spinach'));
        $this->assertCount(1, $catalog->search($dataset->id, '900002'));
        $this->assertCount(0, $catalog->search($dataset->id, 'flour'));
        DB::flushQueryLog();
        $catalog->composition($dataset->id, $results->first()->id);
        $this->assertCount(1, DB::getQueryLog());
        DB::flushQueryLog();
        app(NutritionCalculator::class)->calculate($dataset->id, [
            ['food' => '900001', 'grams' => '50'], ['food' => '900002', 'grams' => '150'],
        ]);
        $this->assertCount(4, DB::getQueryLog());
        DB::disableQueryLog();
    }

    public function test_staff_can_search_read_add_edit_calculate_and_remove_with_no_external_calls(): void
    {
        $dataset = $this->activeFixture();
        $this->seed([DevelopmentClinicalSeeder::class, DevelopmentAuthSeeder::class]);
        $owner = User::where('email', DevelopmentAuthSeeder::EMAIL)->firstOrFail();
        $this->get(self::TOOL)->assertRedirect();
        $this->actingAs($owner)->withSession(['current_practice_id' => $owner->memberships()->first()->practice_id]);
        $this->get(self::TOOL.'?q=epinards')->assertOk()->assertSee('Nutrition tools')->assertSee('Spinach fixture')->assertSee('Épinards cuits');
        $this->get('/fr/nutritionist/nutrition-tools/foods/2098/900001')->assertOk()
            ->assertSee('Épinards')->assertSee('Feuilles fraîches')->assertSee('TEST FIXTURE — NOT CIQUAL DATA')->assertSee('&lt;0,01', false)
            ->assertSee('Autres constituants et micronutriments');
        $this->post(self::TOOL, ['dataset' => $dataset->id, 'q' => 'epinards', 'pick' => '900001'])->assertOk()->assertSee('Weight in grams');
        $items = [['food' => '900001', 'grams' => '50'], ['food' => '900002', 'grams' => '150']];
        $this->post(self::TOOL, ['dataset' => $dataset->id, 'items' => [$items[0]], 'pick' => '900002'])->assertOk()->assertSee('items[1][grams]', false);
        $this->post(self::TOOL, ['dataset' => $dataset->id, 'items' => $items, 'action' => 'calculate'])
            ->assertOk()->assertSee('data-ciqual-results-modal', false)->assertSee('modal-dialog-scrollable', false)
            ->assertSee('data-bs-target="#ciqual-results"', false)->assertSee('View results')
            ->assertSee('9.36')->assertSee('Partial')->assertSee('1 of 2 quantified')->assertSee('Unavailable');
        $this->post(self::TOOL, ['dataset' => $dataset->id, 'items' => $items, 'remove' => '900002'])->assertOk()->assertDontSee('items[1][grams]', false);
        $this->post(self::TOOL, ['dataset' => $dataset->id, 'items' => [['food' => '900001', 'grams' => '0']], 'action' => 'calculate'])
            ->assertOk()->assertSee('enter a positive weight');
        $this->post(self::TOOL, ['dataset' => $dataset->id + 1, 'items' => $items, 'action' => 'calculate'])->assertOk()->assertSee('active Ciqual release changed');
        Http::assertNothingSent();
    }
}
