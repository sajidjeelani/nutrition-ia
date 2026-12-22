<?php

namespace Tests\Feature;

use App\Models\ClinicalDocument;
use App\Models\ClinicalDocumentSection;
use App\Models\Consultation;
use App\Models\HealthLiteracyAnnotation;
use App\Models\NutritionPlan;
use App\Models\Patient;
use App\Services\AI\AiPipelineException;
use App\Services\AI\HealthLiteracyService;
use App\Services\AI\NutritionPlanService;
use App\Services\Clinical\ClinicalDocumentStore;
use App\Services\Clinical\ConsultationStore;
use App\Services\Clinical\CurrentPractitioner;
use App\Services\Clinical\HealthLiteracyStore;
use App\Services\Clinical\NutritionPlanStore;
use App\Services\Clinical\PatientMaterialSources;
use App\Services\Documents\DocumentDraftGenerator;
use Database\Seeders\DevelopmentClinicalSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class DocumentPersistenceTest extends TestCase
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
        $c = new Consultation(['consultation_language' => 'en']);
        $c->practice_id = $this->patient->practice_id;
        $c->patient_id = $this->patient->id;
        $c->practitioner_id = app(CurrentPractitioner::class)->resolve()->id;
        $c->status = 'in_progress';
        $c->started_at = now();
        $c->save();
        $content = ConsultationStore::blank();
        $content['nutrition_goals'] = 'Include soluble fibre.';
        app(ConsultationStore::class)->save($c, ['transcript' => 'Fictional breakfast conversation.', 'documentation' => $content, 'review' => ['format' => 'general', 'sections' => array_fill_keys(ConsultationStore::reviewKeys('general'), ['reviewed' => true, 'needs_clarification' => false])]]);
        $this->consultation = $c->fresh();
    }

    private function url($suffix = '')
    {
        return '/en/nutritionist/consultations/'.$this->consultation->public_id.'/documents'.$suffix;
    }

    private function payload(string $type = 'consultation_summary', bool $copy = true, string $locale = 'en'): array
    {
        $template = config('document-templates.'.$type);
        $keys = $copy ? array_values(array_diff($template['sections'], ['practitioner_notes'])) : $template['sections'];

        return ['public_id' => (string) Str::uuid(), 'version' => 0, 'locale' => $locale, 'template_id' => $type, 'custom_template' => null, 'include_patient' => true, 'document' => ['title' => 'Fictional document', 'date' => '2026-11-09', 'document_type' => $type, 'recipient' => ['name' => 'Dr Fictional', 'role' => 'GP', 'practice' => 'Fictional practice', 'address' => 'Example address', 'email' => 'gp@example.test'], 'patient' => ['name' => 'BROWSER-UNTRUSTED-PATIENT'], 'patient_copy' => $copy, 'closing' => 'Fictional closing', 'practitioner_note' => 'PRIVATE-INTERNAL-NOTE', 'sections' => array_map(fn ($k, $i) => ['_id' => (string) Str::uuid(), 'key' => $k, 'heading' => ucfirst($k), 'content' => $i === 0 ? 'Include soluble fibre. Discuss soluble fibre at breakfast.' : '', 'source_refs' => [], 'warnings' => [], 'required' => $i === 0], $keys, array_keys($keys))], 'reviews' => array_map(fn ($i) => ['reviewed' => $i === 0, 'needsChanges' => false], array_keys($keys))];
    }

    private function saveDocument(?array $payload = null): ClinicalDocument
    {
        $payload ??= $this->payload();
        $this->postJson($this->url('/save'), $payload)->assertOk();

        return ClinicalDocument::where('public_id', $payload['public_id'])->firstOrFail();
    }

    private function snapshot($record)
    {
        return array_intersect_key(app(ClinicalDocumentStore::class)->snapshot($record), array_flip(['public_id', 'version', 'locale', 'template_id', 'custom_template', 'include_patient', 'document', 'reviews']));
    }

    private function approve($record)
    {
        $this->post('/en/nutritionist/documents/'.$record->public_id.'/approve', ['confirmed' => 1, 'version' => $record->version])->assertRedirect();

        return $record->fresh();
    }

    private function hlUrl($source)
    {
        return '/en/nutritionist/materials/'.($source instanceof NutritionPlan ? 'nutrition_plan' : 'clinical_document').'/'.$source->public_id.'/explanations';
    }

    private function annotation($source, string $term = 'soluble fibre', int $occurrence = 1, string $status = 'accepted', ?string $locale = null): array
    {
        $sections = app(PatientMaterialSources::class)->sections($source);
        $key = array_key_first($sections);
        $text = $sections[$key];
        $start = HealthLiteracyService::occurrences($text, $term)[$occurrence];

        return ['id' => (string) Str::uuid(), 'source_section' => $key, 'source_text_hash' => HealthLiteracyService::signature($text), 'term' => $term, 'occurrence_index' => $occurrence, 'start_offset' => $start, 'end_offset' => $start + mb_strlen($term), 'explanation' => 'A type of fibre that dissolves in water.', 'locale' => $locale ?? $source->locale, 'review_status' => $status, 'source' => 'manual'];
    }

    private function annotationPayload($source, array $items, array $removed = []): array
    {
        return ['version' => app(HealthLiteracyStore::class)->version($source), 'annotations' => $items, 'removed_ids' => $removed];
    }

    public function test_document_save_reopen_recipient_review_and_stable_section_identity()
    {
        $doc = $this->saveDocument();
        $ids = $doc->sections->pluck('public_id')->all();
        $data = $this->snapshot($doc);
        $data['document']['sections'][0]['content'] = "  Edited fictional draft.\nSecond line.  ";
        $data['reviews'][0] = ['reviewed' => false, 'needsChanges' => true];
        $data['document']['recipient']['name'] = 'Dr Updated Fictional';
        $this->postJson($this->url('/save'), $data)->assertOk();
        $fresh = $doc->fresh();
        $this->assertSame($ids, $fresh->sections->pluck('public_id')->all());
        $this->assertSame($data['document']['sections'][0]['content'], $fresh->sections->first()->content);
        $this->assertTrue($fresh->sections->first()->needs_changes);
        $this->assertSame('Dr Updated Fictional', $fresh->recipient_name);
        $this->assertSame('PRIVATE-INTERNAL-NOTE', $fresh->internal_practitioner_note);
        $this->assertDatabaseCount('clinical_document_sections', 4);
        foreach (['en', 'fr'] as $locale) {
            $this->get('/'.$locale.'/nutritionist/documents/'.$doc->public_id)->assertOk()->assertSee('Edited fictional draft.')->assertDontSee('BROWSER-UNTRUSTED-PATIENT');
        }$this->get($this->url())->assertOk()->assertSee('Consultation summary');
        $this->get('/en/nutritionist/patients/'.$this->patient->public_id)->assertOk()->assertSee('Fictional document');
        $this->postJson($this->url('/save'), $data)->assertConflict();
    }

    public function test_approval_requires_saved_complete_review_and_is_immutable()
    {
        $payload = $this->payload();
        $payload['reviews'][0]['reviewed'] = false;
        $doc = $this->saveDocument($payload);
        $this->postJson('/en/nutritionist/documents/'.$doc->public_id.'/approve', ['confirmed' => 1, 'version' => $doc->version])->assertUnprocessable();
        $data = $this->snapshot($doc);
        $data['reviews'][0]['reviewed'] = true;
        $this->postJson($this->url('/save'), $data)->assertOk();
        $doc = $this->approve($doc->fresh());
        $this->assertNotNull($doc->approved_at);
        $this->assertSame('approved', $doc->status);
        $this->postJson($this->url('/save'), $this->snapshot($doc))->assertForbidden();
        $this->get('/en/nutritionist/documents/'.$doc->public_id)->assertOk()->assertSee('readonly')->assertDontSee('Save &amp; Share With Patient', false);
    }

    public function test_legacy_documents_preserve_patient_copy_boundary()
    {
        $internal = $this->approve($this->saveDocument($this->payload('consultation_summary', false)));
        $copy = $this->saveDocument($this->payload());

        $this->get('/en/nutritionist/documents/'.$internal->public_id)
            ->assertOk()->assertSee('readonly')->assertDontSee('Save &amp; Share With Patient', false);
        $this->get('/en/nutritionist/documents/'.$copy->public_id)
            ->assertOk()->assertSee('Save &amp; Share With Patient', false);

        $copy = $this->approve($copy);
        $this->get('/en/nutritionist/documents/'.$copy->public_id)
            ->assertOk()->assertSee('readonly');
    }

    public function test_simple_summary_draft_and_share_reaches_only_its_patient()
    {
        $this->consultation->transcript->update(['content' => 'I am 36 years old. My height is 5 foot 6 inch and my weight is 70 kg.']);
        $page = $this->get($this->url())->assertOk()->assertSee('Consultation summary')
            ->assertSee('Age (patient reported): 36 years')
            ->assertSee('Height (patient reported): 5 ft 6 in')
            ->assertSee('Weight (patient reported): 70 kg')
            ->assertSee('Save &amp; Share With Patient', false)
            ->assertDontSee('Print preview');
        $this->assertSame(2, substr_count($page->getContent(), '<textarea'));
        $this->get('/fr/nutritionist/consultations/'.$this->consultation->public_id.'/documents')
            ->assertOk()->assertSee('Informations complémentaires')->assertSee('Enregistrer et partager avec le patient');
        $this->consultation->transcript->update(['content' => 'J’ai 36 ans. Je mesure 175 cm et je pèse 70 kg.']);
        $this->get('/fr/nutritionist/consultations/'.$this->consultation->public_id.'/documents')
            ->assertOk()->assertSee('Âge (déclaré par le patient) : 36 ans')
            ->assertSee('Taille (déclarée par le patient) : 175 cm')
            ->assertSee('Poids (déclaré par le patient) : 70 kg');

        $form = ['summary' => 'Patient: '.$this->patient->full_name."\nPatient reports a regular breakfast.",
            'extra_details' => 'Follow up on breakfast routine.', 'document_id' => '', 'version' => 0, 'intent' => 'draft'];
        $this->post($this->url('/simple'), $form)->assertRedirect();
        $doc = ClinicalDocument::where('template_id', 'simple_consultation_summary')->sole();
        $this->assertSame('draft', $doc->status);
        $this->assertTrue($doc->patient_copy);
        $this->assertSame('Follow up on breakfast routine.', $doc->sections->firstWhere('section_key', 'extra_details')->content);
        $sectionIds = $doc->sections->pluck('public_id')->all();

        $form['document_id'] = $doc->public_id;
        $form['version'] = $doc->version;
        $form['intent'] = 'share';
        $this->post($this->url('/simple'), $form)->assertRedirect();
        $this->assertSame('approved', $doc->fresh()->status);
        $this->assertSame($sectionIds, $doc->fresh()->sections->pluck('public_id')->all());

        $token = basename(app(\App\Services\Portal\PortalAccessStore::class)->invite($this->patient, $this->patient->email, 'en'));
        $patientUser = app(\App\Services\Portal\PortalAccessStore::class)->activate($token, 'Portal-Fictional-2026!', 'en');
        \Illuminate\Support\Facades\Auth::logout();
        session()->forget('password_hash_web');
        $this->post('/en/patient/login', ['email' => $patientUser->email, 'password' => 'Portal-Fictional-2026!'])->assertRedirect('/en/patient');
        $this->get('/en/patient')->assertOk()->assertSee('Consultation summary');
        $this->get('/en/patient/documents/'.$doc->public_id)->assertOk()->assertSee('Follow up on breakfast routine.');
    }

    public function test_custom_template_frozen_snapshot_and_french_content_reopen()
    {
        $data = $this->payload('consultation_summary', true, 'fr');
        $data['template_id'] = 'custom';
        $data['custom_template'] = ['name' => 'Modèle fictif', 'headings' => ['Résumé personnel', 'Suite'], 'instructions' => 'Ton concis'];
        $data['document']['title'] = 'Document français';
        $data['document']['sections'] = array_slice($data['document']['sections'], 0, 2);
        foreach ($data['document']['sections'] as $i => &$s) {
            $s['key'] = 'custom_'.($i + 1);
            $s['heading'] = $data['custom_template']['headings'][$i];
        }unset($s);
        $data['reviews'] = array_slice($data['reviews'], 0, 2);
        $doc = $this->saveDocument($data);
        $this->assertSame('fr', $doc->locale);
        $this->assertSame('Résumé personnel', $doc->template_snapshot['headings'][0]);
        $this->get('/en/nutritionist/documents/'.$doc->public_id)->assertOk()->assertSee('Résumé personnel');
    }

    public function test_generation_regeneration_redraft_and_provider_failure_never_autosave()
    {
        $doc = $this->saveDocument();
        $before = $doc->sections->first()->content;
        $fake = new class implements DocumentDraftGenerator
        {
            public int $calls = 0;

            public bool $fail = false;

            public function generate(string $instructions, array $input, array $schema): array
            {
                $this->calls++;
                if ($this->fail) {
                    throw new AiPipelineException('SENTINEL-RAW-PROVIDER-ERROR');
                }

return ['sections' => array_map(fn ($key) => ['key' => $key, 'content' => 'Include soluble fibre.', 'source_refs' => [isset($input['source_catalog']['current.section_text']) ? 'current.section_text' : 'current.nutrition_goals']], $input['template_sections'])];
            }
        };
        $this->app->instance(DocumentDraftGenerator::class, $fake);
        $input = ['template_id' => 'consultation_summary', 'document_type' => 'consultation_summary', 'document_locale' => 'en', 'patient_copy' => true, 'fictional_consent' => true, 'reviewed' => true, 'include_patient' => true, 'history_sections' => [], 'plan_reviewed' => false, 'recipient_context' => []];
        unset($input['fictional_consent']);
        $this->postJson($this->url('/generate'), $input)->assertOk();
        $this->postJson($this->url('/generate'), $input)->assertOk();
        $input['redraft'] = ['key' => 'summary', 'content' => $before, 'instruction' => 'Concise', 'source_refs' => []];
        $this->postJson($this->url('/generate'), $input)->assertOk();
        $logs=[];\Illuminate\Support\Facades\Log::listen(function($event)use(&$logs){$logs[]=[$event->message,$event->context];});
        $fake->fail = true;
        $this->postJson($this->url('/generate'), $input)->assertStatus(503);
        $this->assertStringNotContainsString('SENTINEL',json_encode($logs));
        $this->assertSame(4, $fake->calls);
        $this->assertSame($before, $doc->fresh()->sections->first()->content);
        $this->assertDatabaseCount('clinical_documents', 1);
        $this->assertDatabaseCount('health_literacy_annotations', 0);
    }

    public function test_document_transaction_rolls_back_on_section_failure()
    {
        $doc = $this->saveDocument();
        $data = $this->snapshot($doc);
        $data['document']['title'] = 'Should roll back';
        $data['document']['sections'][0]['content'] = 'This section write must fail.';
        ClinicalDocumentSection::updating(function () {
            throw new \RuntimeException('isolated section failure');
        });
        try {
            $this->postJson($this->url('/save'), $data)->assertStatus(500);
        } finally {
            ClinicalDocumentSection::flushEventListeners();
        }$this->assertSame('Fictional document', $doc->fresh()->title);
        $this->assertSame(1, $doc->fresh()->version);
    }

    public function test_annotations_reload_occurrence_two_stable_ids_and_patient_allowlist()
    {
        $doc = $this->approve($this->saveDocument());
        $accepted = $this->annotation($doc);
        $unreviewed = $this->annotation($doc, 'soluble fibre', 0, 'not_reviewed');
        $unreviewed['explanation'] = 'UNREVIEWED-DEFINITION';
        $rejected = $this->annotation($doc, 'breakfast', 0, 'rejected');
        $rejected['explanation'] = 'REJECTED-DEFINITION';
        $items = [$accepted, $unreviewed, $rejected];
        $this->postJson($this->hlUrl($doc), $this->annotationPayload($doc, $items))->assertOk();
        $id = HealthLiteracyAnnotation::where('public_id', $accepted['id'])->value('id');
        $this->postJson($this->hlUrl($doc), $this->annotationPayload($doc, $items))->assertOk();
        $this->assertDatabaseCount('health_literacy_annotations', 3);
        $row = HealthLiteracyAnnotation::find($id);
        $this->assertSame(1, $row->occurrence_index);
        $this->assertSame($accepted['start_offset'], $row->start_offset);
        $this->get($this->hlUrl($doc))->assertOk()->assertSee($accepted['id']);
        $this->get('/en/development/patients/'.$this->patient->public_id.'/documents/'.$doc->public_id)->assertOk()->assertSee($accepted['explanation'])->assertDontSee('UNREVIEWED-DEFINITION')->assertDontSee('REJECTED-DEFINITION')->assertDontSee('PRIVATE-INTERNAL-NOTE')->assertDontSee('source_signature')->assertDontSee('created_by_practitioner_id');
    }

    public function test_exact_match_overlap_and_whole_set_failure_roll_back()
    {
        $doc = $this->saveDocument();
        $a = $this->annotation($doc);
        $bad = $a;
        $bad['term'] = 'soluble fiber';
        $this->postJson($this->hlUrl($doc), $this->annotationPayload($doc, [$bad]))->assertUnprocessable();
        $inner = $this->annotation($doc, 'fibre', 1);
        $this->postJson($this->hlUrl($doc), $this->annotationPayload($doc, [$a, $inner]))->assertUnprocessable();
        $this->assertDatabaseCount('health_literacy_annotations', 0);
        $this->postJson($this->hlUrl($doc), $this->annotationPayload($doc, [$a]))->assertOk();
        $bad = $this->annotation($doc);
        $bad['id'] = (string) Str::uuid();
        $bad['start_offset'] = 0;
        $a['review_status'] = 'rejected';
        $this->postJson($this->hlUrl($doc), $this->annotationPayload($doc, [$a, $bad]))->assertUnprocessable();
        $this->assertSame('accepted', HealthLiteracyAnnotation::first()->review_status);
    }

    public function test_draft_source_change_keeps_stale_annotation_and_suppresses_patient_display()
    {
        $doc = $this->saveDocument();
        $a = $this->annotation($doc);
        $this->postJson($this->hlUrl($doc), $this->annotationPayload($doc, [$a]))->assertOk();
        $sectionId = $doc->sections->first()->id;
        $data = $this->snapshot($doc);
        $data['document']['sections'][0]['content'] = 'Include more fibre.';
        $this->postJson($this->url('/save'), $data)->assertOk();
        $doc = $this->approve($doc->fresh());
        $this->assertSame($sectionId, $doc->sections->first()->id);
        $this->assertDatabaseCount('health_literacy_annotations', 1);
        $this->assertSame('accepted', HealthLiteracyAnnotation::first()->review_status);
        $this->assertTrue(app(HealthLiteracyStore::class)->snapshot($doc)['annotations'][0]['stale']);
        $this->assertSame([], app(HealthLiteracyStore::class)->patient($doc));
        $this->get('/en/development/patients/'.$this->patient->public_id.'/documents/'.$doc->public_id)->assertOk()->assertDontSee($a['explanation']);
    }

    public function test_locale_matching_explicit_removal_and_no_omission_delete()
    {
        $doc = $this->approve($this->saveDocument());
        $a = $this->annotation($doc, 'soluble fibre', 0, 'accepted', 'fr');
        $this->postJson($this->hlUrl($doc), $this->annotationPayload($doc, [$a]))->assertOk();
        $this->assertSame([], app(HealthLiteracyStore::class)->patient($doc));
        $this->postJson($this->hlUrl($doc), $this->annotationPayload($doc, []))->assertOk();
        $this->assertDatabaseCount('health_literacy_annotations', 1);
        $this->postJson($this->hlUrl($doc), $this->annotationPayload($doc, [], [$a['id']]))->assertOk();
        $this->assertDatabaseCount('health_literacy_annotations', 0);
    }

    public function test_annotation_generation_does_not_autosave_or_destroy_existing_records()
    {
        $doc = $this->saveDocument();
        $a = $this->annotation($doc);
        $this->postJson($this->hlUrl($doc), $this->annotationPayload($doc, [$a]))->assertOk();
        $fake = new class implements DocumentDraftGenerator
        {
            public int $calls = 0;

            public function generate(string $instructions, array $input, array $schema): array
            {
                $this->calls++;

                return ['annotations' => [['term' => 'soluble fibre', 'exact_source_text' => 'soluble fibre', 'source_section' => 'document.summary', 'occurrence_index' => 0, 'explanation' => 'A type of fibre that dissolves in water.']]];
            }
        };
        $this->app->instance(DocumentDraftGenerator::class, $fake);
        $this->postJson($this->hlUrl($doc).'/generate', ['preferred_language' => 'en', 'fictional_consent' => true, 'patient_facing_reviewed' => true, 'sections' => ['document.summary' => 'BROWSER-UNTRUSTED']])->assertOk();
        $this->assertSame(1, $fake->calls);
        $this->assertDatabaseCount('health_literacy_annotations', 1);
    }

    public function test_cross_practice_patient_ownership_policies_and_source_allowlist()
    {
        $doc = $this->approve($this->saveDocument());
        $other = Patient::factory()->create();
        $this->get('/en/development/patients/'.$other->public_id.'/documents/'.$doc->public_id)->assertNotFound();
        $foreign = Consultation::factory()->create();
        $foreignDoc = new ClinicalDocument(['template_id' => 'consultation_summary', 'document_type' => 'consultation_summary', 'locale' => 'en', 'title' => 'OTHER-PRACTICE']);
        $foreignDoc->forceFill(['practice_id' => $foreign->practice_id, 'patient_id' => $foreign->patient_id, 'consultation_id' => $foreign->id, 'practitioner_id' => $foreign->practitioner_id])->save();
        $this->get('/en/nutritionist/documents/'.$foreignDoc->public_id)->assertNotFound();
        $this->get($this->hlUrl($foreignDoc))->assertNotFound();
        $data = $this->payload();
        $data['public_id'] = $foreignDoc->public_id;
        $data['version'] = 1;
        $this->postJson($this->url('/save'), $data)->assertNotFound();
        foreach (['transcript', 'soap', 'adime', 'pes', 'education'] as $type) {
            $this->get(str_replace('/clinical_document/', '/'.$type.'/', $this->hlUrl($doc)))->assertNotFound();
        }$a = $this->annotation($doc);
        $a['source_section'] = 'document.practitioner_notes';
        $this->postJson($this->hlUrl($doc), $this->annotationPayload($doc, [$a]))->assertUnprocessable();
        $this->productionConfiguration();
        $this->get('/en/development/patients/'.$this->patient->public_id.'/documents/'.$doc->public_id)->assertNotFound();
    }

    public function test_cross_patient_annotation_ids_and_composite_foreign_keys()
    {
        $first = $this->saveDocument();
        $second = $this->saveDocument();
        $a = $this->annotation($first);
        $this->postJson($this->hlUrl($first), $this->annotationPayload($first, [$a]))->assertOk();
        $this->postJson($this->hlUrl($second), $this->annotationPayload($second, [$a]))->assertUnprocessable();
        $other = Patient::factory()->create();
        try {
            DB::transaction(fn () => DB::table('clinical_document_sections')->where('id', $first->sections->first()->id)->update(['practice_id' => $other->practice_id, 'patient_id' => $other->id]));
            $this->fail('FK accepted an unrelated section owner');
        } catch (QueryException $e) {
            $this->assertStringContainsString('FOREIGN KEY', $e->getMessage());
        }try {
            DB::transaction(fn () => DB::table('health_literacy_annotations')->where('public_id', $a['id'])->update(['patient_id' => $other->id]));
            $this->fail('FK accepted an unrelated annotation patient');
        } catch (QueryException $e) {
            $this->assertStringContainsString('FOREIGN KEY', $e->getMessage());
        }
    }

    public function test_approved_plan_annotations_load_in_stored_patient_plan()
    {
        $plan = array_fill_keys(NutritionPlanService::FIELDS, null);
        $plan['plan_title'] = 'Fictional plan';
        $plan['primary_goals'] = 'Include soluble fibre. Discuss soluble fibre at breakfast.';
        $plan['meal_days'] = [['_id' => (string) Str::uuid(), 'day' => 1, 'meals' => [['_id' => (string) Str::uuid(), 'meal_type' => 'breakfast', 'title' => 'Oats', 'description' => null, 'ingredients' => [], 'portion_guidance' => null, 'preparation_steps' => [], 'nutrition' => array_fill_keys(['calories_kcal', 'protein_g', 'carbohydrate_g', 'fat_g', 'fibre_g', 'source'], null), 'notes' => null, 'evidence' => []]]]];
        $record = app(NutritionPlanStore::class)->save($this->consultation, ['public_id' => (string) Str::uuid(), 'version' => 0, 'locale' => 'en', 'patient_visible_notes' => false, 'plan' => $plan, 'states' => [[['reviewed' => true, 'needs_changes' => false, 'reasons' => []]]], 'goal_ids' => [(string) Str::uuid()]]);
        app(NutritionPlanStore::class)->approve($record,$record->version);
        $record = $record->fresh();
        $a = $this->annotation($record);
        $this->postJson($this->hlUrl($record),$this->annotationPayload($record,[$a]))->assertOk();
        $this->get('/en/development/patients/'.$this->patient->public_id.'/plans/'.$record->public_id)->assertOk()->assertSee($a['explanation'])->assertDontSee('source_digest');
        $this->assertSame('nutrition_plan',HealthLiteracyAnnotation::first()->source_type);
    }
    public function test_document_print_requires_approval_and_records_bounded_event()
    {
        $doc=$this->saveDocument();$url='/en/nutritionist/documents/'.$doc->public_id.'/print-audit';
        $this->post($url)->assertStatus(409);$this->assertSame(0,\App\Models\AuditEvent::where('action','clinical_document.print_preview')->count());
        $this->approve($doc);$this->post($url)->assertNoContent();
        $event=\App\Models\AuditEvent::where('action','clinical_document.print_preview')->sole();$this->assertSame($doc->public_id,$event->resource_public_id);$this->assertNull($event->metadata);
    }
}
