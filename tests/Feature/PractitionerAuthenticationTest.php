<?php

namespace Tests\Feature;

use App\Models\ClinicalDocument;
use App\Models\Consultation;
use App\Models\NutritionPlan;
use App\Models\Patient;
use App\Models\Practice;
use App\Models\PracticeMembership;
use App\Models\Practitioner;
use App\Models\User;
use Database\Seeders\DevelopmentAuthSeeder;
use Database\Seeders\DevelopmentClinicalSeeder;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PractitionerAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->seed(DevelopmentClinicalSeeder::class);
        $this->seed(DevelopmentAuthSeeder::class);
        $this->owner = User::where('email', DevelopmentAuthSeeder::EMAIL)->firstOrFail();
    }

    public function actingAs(Authenticatable $user, $guard = null)
    {
        session()->forget(['password_hash_web', 'current_practice_id']);

        return parent::actingAs($user, $guard);
    }

    private function signIn(array $extra = [])
    {
        return $this->post('/en/login', array_merge(['email' => DevelopmentAuthSeeder::EMAIL, 'password' => DevelopmentAuthSeeder::PASSWORD], $extra));
    }

    private function member(string $role = 'practitioner', string $status = 'active', ?Practice $practice = null, bool $profile = true): User
    {
        $practice ??= $this->owner->memberships->first()->practice;
        $u = User::create(['name' => 'Fictional Member', 'email' => Str::uuid().'@example.test', 'password' => 'Another-Local-2026!', 'locale' => 'en']);
        $m = new PracticeMembership(['role' => $role, 'status' => $status, 'joined_at' => now()]);
        $m->practice_id = $practice->id;
        $m->user_id = $u->id;
        $m->save();
        if ($profile) {
            $p = new Practitioner(['display_name' => $u->name, 'profession' => 'Fictional dietitian', 'status' => 'active', 'locale' => 'en']);
            $p->practice_id = $practice->id;
            $p->user_id = $u->id;
            $p->save();
        }

return $u;
    }

    private function otherPractice(): Practice
    {
        return Practice::create(['name' => 'Other fictional practice', 'slug' => Str::uuid(), 'status' => 'active', 'default_locale' => 'en', 'timezone' => 'Europe/Paris']);
    }

    public function test_guest_routes_redirect_locally_without_clinical_html()
    {
        foreach (['fr', 'en'] as $l) {
            foreach (['patients', 'consultations', 'documents/copied-id', 'materials/nutrition_plan/copied-id/explanations', 'nutrition-plans/copied-id'] as $path) {
                $this->get('/'.$l.'/nutritionist/'.$path)->assertRedirect('/'.$l.'/login')->assertDontSee('Léa');
            }
        }
    }

    public function test_login_normalizes_email_hashes_password_regenerates_session_and_records_time()
    {
        $this->withSession(['marker' => 'safe']);
        $id = session()->getId();
        $this->signIn(['email' => ' CAMILLE.BERNARD@EXAMPLE.TEST '])->assertRedirect('/en/application');
        $this->assertAuthenticatedAs($this->owner);
        $this->assertNotEquals($id, session()->getId());
        $this->assertNotNull($this->owner->fresh()->last_login_at);
        $this->assertTrue(Hash::check(DevelopmentAuthSeeder::PASSWORD, $this->owner->password));
        $this->assertStringNotContainsString(DevelopmentAuthSeeder::PASSWORD, json_encode($this->owner));
    }

    public function test_failed_credentials_are_generic_and_password_is_not_flashed()
    {
        $this->signIn(['password' => 'wrong'])->assertSessionHasErrors(['email' => __('access.credentials')]);
        $this->assertGuest();
        $this->assertNull(session()->getOldInput('password'));
        $this->signIn(['email' => 'missing@example.test'])->assertSessionHasErrors('email');
    }

    public function test_login_rate_limit_uses_normalized_email_and_ip()
    {
        for ($i = 0; $i < 5; $i++) {
            $this->signIn(['password' => 'wrong'])->assertSessionHasErrors('email');
        }$this->signIn()->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_disabled_user_cannot_login_and_existing_session_is_revoked()
    {
        $this->owner->forceFill(['status' => 'disabled'])->save();
        $this->signIn()->assertSessionHasErrors('email');
        $this->actingAs($this->owner)->get('/en/nutritionist/patients')->assertRedirect('/en/login');
        $this->assertGuest();
    }

    public function test_logout_is_post_only_and_invalidates_session()
    {
        $this->actingAs($this->owner)->withSession(['private_marker' => 'old']);
        $this->get('/en/logout')->assertStatus(405);
        $this->post('/en/logout')->assertRedirect('/en/login');
        $this->assertGuest();
        $this->assertNull(session('private_marker'));
        $this->get('/en/nutritionist/patients')->assertRedirect('/en/login');
    }

    public function test_safe_intended_destination_is_retained_and_external_destinations_rejected()
    {
        $this->withSession(['url.intended' => 'http://127.0.0.1:8000/en/nutritionist/consultations']);
        $this->signIn()->assertRedirect('http://127.0.0.1:8000/en/nutritionist/consultations');
        Auth::logout();
        $this->withSession(['url.intended' => 'https://evil.example/en/nutritionist/patients']);
        $this->signIn()->assertRedirect('/en/application');
    }

    public function test_single_membership_auto_selects_and_production_requires_real_identity()
    {
        $this->actingAs($this->owner);
        $this->productionConfiguration();
        $this->get('/en/nutritionist/patients')->assertOk();
        $this->assertEquals($this->owner->memberships->first()->practice_id, session('current_practice_id'));
        Auth::logout();
        $this->get('/en/nutritionist/patients')->assertRedirect('/en/login');
    }

    public function test_no_invited_and_suspended_memberships_cannot_enter()
    {
        foreach (['invited', 'suspended'] as $status) {
            $u = $this->member(status: $status);
            $this->actingAs($u)->get('/en/nutritionist/patients')->assertForbidden();
        }$u = User::create(['name' => 'No membership', 'email' => 'none@example.test', 'password' => 'Example-Local-2026!']);
        $this->actingAs($u)->get('/en/application')->assertForbidden();
    }

    public function test_multiple_practices_require_selection_and_switch_revalidates()
    {
        $other = $this->otherPractice();
        $m = new PracticeMembership(['role' => 'admin', 'status' => 'active']);
        $m->practice_id = $other->id;
        $m->user_id = $this->owner->id;
        $m->save();
        $this->actingAs($this->owner)->get('/en/nutritionist/patients')->assertRedirect('/en/practice/choose');
        $this->get('/en/practice/choose')->assertOk()->assertSee($other->name);
        $this->post('/en/practice/choose', ['membership' => $m->public_id])->assertRedirect('/en/application');
        $this->assertEquals($other->id, session('current_practice_id'));
        $this->get('/en/nutritionist/patients')->assertForbidden();
        $m->update(['status' => 'suspended']);
        $this->get('/en/nutritionist/patients')->assertOk();
        $this->assertNotEquals($other->id, session('current_practice_id'));
        $this->post('/en/practice/choose', ['membership' => (string) Str::uuid()])->assertNotFound();
    }

    public function test_practitioner_cannot_manage_team_or_practice_and_navigation_matches()
    {
        $u = $this->member();
        $this->actingAs($u)->get('/en/practice/team')->assertForbidden();
        $this->get('/en/practice/settings')->assertForbidden();
        $this->get('/en/nutritionist/patients')->assertOk()->assertDontSee('href="http://127.0.0.1:8000/en/practice/team"', false)->assertSee('action="http://127.0.0.1:8000/en/logout"', false);
    }

    public function test_management_navigation_is_hidden_without_disabling_direct_routes(): void
    {
        $this->actingAs($this->owner);

        foreach (['fr', 'en'] as $locale) {
            $html = $this->get('/'.$locale.'/nutritionist/patients')->assertOk()->getContent();

            foreach (['team.index', 'practice.settings', 'practice.choose', 'practice.security', 'practice.privacy.index'] as $route) {
                $this->assertStringNotContainsString('href="'.route($route, ['locale' => $locale]).'"', $html);
            }

            $this->assertStringContainsString('href="'.route('account.show', ['locale' => $locale]).'"', $html);
        }

        $this->get('/en/practice/team')->assertOk();
        $this->get('/en/practice/settings')->assertOk();
    }

    public function test_admin_without_profile_has_operational_access_only()
    {
        $u = $this->member('admin', profile: false);
        $this->actingAs($u)->get('/en/practice/team')->assertOk();
        $this->get('/en/practice/settings')->assertOk();
        $this->get('/en/nutritionist/patients')->assertForbidden();
        $this->get('/en/application')->assertRedirect('/en/account');
    }

    public function test_owner_creates_linked_member_and_duplicate_email_is_rejected()
    {
        $this->actingAs($this->owner);
        $data = ['name' => 'Fictional New', 'email' => ' NEW.MEMBER@EXAMPLE.TEST ', 'password' => 'Temporary-2026!', 'role' => 'practitioner', 'profession' => 'Dietitian', 'locale' => 'en'];
        $this->post('/en/practice/team', $data)->assertRedirect();
        $u = User::where('email', 'new.member@example.test')->firstOrFail();
        $m = $u->memberships->first();
        $p = $u->practitioners->first();
        $this->assertEquals($m->practice_id, $p->practice_id);
        $this->assertTrue(Hash::check($data['password'], $u->password));
        $this->assertNotEquals($data['password'], $u->password);
        $count = User::count();
        $this->post('/en/practice/team', $data)->assertSessionHasErrors('email');
        $this->assertEquals($count, User::count());
        $this->productionConfiguration();
        $this->withSession(['_token'=>'production-csrf'])->post('/en/practice/team', array_merge($data, ['_token' => 'production-csrf']))->assertForbidden();
    }

    public function test_last_owner_and_self_suspension_are_blocked()
    {
        $this->actingAs($this->owner);
        $m = $this->owner->memberships->first();
        $this->put('/en/practice/team/'.$m->public_id, ['role' => 'practitioner', 'status' => 'active'])->assertSessionHasErrors('membership');
        $this->put('/en/practice/team/'.$m->public_id, ['role' => 'owner', 'status' => 'suspended'])->assertSessionHasErrors('membership');
        $this->assertSame('owner', $m->fresh()->role);
    }

    public function test_admin_cannot_promote_to_owner_or_modify_owner()
    {
        $u = $this->member('admin');
        $this->actingAs($u);
        $m = $u->memberships->first();
        $this->put('/en/practice/team/'.$m->public_id, ['role' => 'owner', 'status' => 'active'])->assertForbidden();
        $owner = $this->owner->memberships->first();
        $this->put('/en/practice/team/'.$owner->public_id, ['role' => 'admin', 'status' => 'active'])->assertForbidden();
    }

    public function test_owner_can_suspend_reactivate_and_change_member_role()
    {
        $u = $this->member();
        $m = $u->memberships->first();
        $this->actingAs($this->owner);
        $this->put('/en/practice/team/'.$m->public_id, ['role' => 'admin', 'status' => 'suspended'])->assertRedirect();
        $this->assertSame('suspended', $m->fresh()->status);
        $this->actingAs($u)->get('/en/nutritionist/patients')->assertForbidden();
        $this->actingAs($this->owner)->put('/en/practice/team/'.$m->public_id, ['role' => 'practitioner', 'status' => 'active'])->assertRedirect();
        $this->actingAs($u)->get('/en/nutritionist/patients')->assertOk();
    }

    public function test_other_practice_clinical_and_membership_ids_are_denied()
    {
        $other = $this->otherPractice();
        $u = $this->member(practice: $other);
        $patient = Patient::first();
        $this->actingAs($u)->get('/en/nutritionist/patients/'.$patient->public_id)->assertNotFound();
        $this->get('/en/nutritionist/consultations/'.Str::ulid())->assertNotFound();
        $this->get('/en/nutritionist/nutrition-plans/'.Str::uuid())->assertNotFound();
        $this->get('/en/nutritionist/documents/'.Str::uuid())->assertNotFound();
        $this->get('/en/nutritionist/materials/nutrition_plan/'.Str::uuid().'/explanations')->assertNotFound();
        $m = $u->memberships->first();
        $this->actingAs($this->owner)->put('/en/practice/team/'.$m->public_id, ['role' => 'admin', 'status' => 'active'])->assertNotFound();
    }

    public function test_password_change_checks_current_password_and_revokes_old_password()
    {
        $this->actingAs($this->owner);
        $new = 'Replacement-Local-2026!';
        $this->put('/en/account/password', ['current_password' => 'wrong', 'password' => $new, 'password_confirmation' => $new])->assertSessionHasErrors('current_password');
        $this->put('/en/account/password', ['current_password' => DevelopmentAuthSeeder::PASSWORD, 'password' => $new, 'password_confirmation' => $new])->assertRedirect();
        $this->assertTrue(Hash::check($new, $this->owner->fresh()->password));
        $this->assertFalse(Hash::check(DevelopmentAuthSeeder::PASSWORD, $this->owner->fresh()->password));
        $this->assertNotNull($this->owner->fresh()->remember_token);
        Auth::logout();
        $this->signIn()->assertSessionHasErrors('email');
        $this->signIn(['password' => $new])->assertRedirect('/en/application');
    }

    public function test_account_and_practice_updates_are_bounded()
    {
        $this->actingAs($this->owner);
        $this->put('/en/account', ['name' => 'Camille Fictional', 'locale' => 'fr', 'status' => 'disabled'])->assertRedirect('/fr/account');
        $this->assertSame('active', $this->owner->fresh()->status);
        $this->put('/en/practice/settings', ['name' => 'Fictional practice renamed', 'default_locale' => 'en', 'timezone' => 'Europe/Paris', 'status' => 'disabled'])->assertRedirect();
        $this->assertSame('active', $this->owner->memberships->first()->practice->fresh()->status);
        $this->put('/en/practice/settings', ['name' => 'X', 'default_locale' => 'zz', 'timezone' => 'invalid'])->assertSessionHasErrors(['default_locale', 'timezone']);
    }

    public function test_development_seed_is_idempotent_preserves_profile_and_refuses_production()
    {
        $p = $this->owner->practitioners->first();
        $id = $p->id;
        $this->seed(DevelopmentAuthSeeder::class);
        $this->assertSame($id, $this->owner->practitioners()->first()->id);
        $this->assertEquals(1, User::count());
        $this->productionConfiguration();
        $this->expectException(\RuntimeException::class);
        (new DevelopmentAuthSeeder)->run();
    }

    public function test_practitioner_membership_fk_rejects_wrong_practice()
    {
        $other = $this->otherPractice();
        $u = $this->member(practice: $other);
        $this->expectException(QueryException::class);
        DB::table('practitioners')->where('user_id', $this->owner->id)->update(['user_id' => $u->id]);
    }

    public function test_local_patient_preview_stays_closed_in_production()
    {
        $this->actingAs($this->owner);
        $this->productionConfiguration();
        $this->get('/en/development/patients/'.Str::ulid().'/plans/'.Str::uuid())->assertNotFound();
    }

    public function test_localized_views_render_and_translations_match()
    {
        $this->actingAs($this->owner);
        foreach (['fr', 'en'] as $l) {
            foreach (['account', 'practice/choose', 'practice/team', 'practice/settings', 'nutritionist/patients'] as $path) {
                $this->get('/'.$l.'/'.$path)->assertOk()->assertSee('<html lang="'.$l.'">', false);
            }
        } $this->assertSame(array_keys(require lang_path('fr/access.php')), array_keys(require lang_path('en/access.php')));
    }

    public function test_linking_existing_profile_keeps_its_record_ownership()
    {
        $p = $this->owner->practitioners->first();
        $patient = Patient::first();
        $c = new Consultation(['consultation_language' => 'en']);
        $c->practice_id = $p->practice_id;
        $c->patient_id = $patient->id;
        $c->practitioner_id = $p->id;
        $c->status = 'in_progress';
        $c->save();
        $plan = new NutritionPlan;
        $plan->forceFill(['practice_id' => $p->practice_id, 'patient_id' => $patient->id, 'consultation_id' => $c->id, 'practitioner_id' => $p->id, 'locale' => 'en', 'status' => 'draft', 'version' => 1, 'content' => [], 'starts_on' => '2026-11-09'])->save();
        $d = new ClinicalDocument;
        $d->forceFill(['practice_id' => $p->practice_id, 'patient_id' => $patient->id, 'consultation_id' => $c->id, 'practitioner_id' => $p->id, 'template_id' => 'gp_letter', 'document_type' => 'gp_letter', 'locale' => 'en', 'title' => 'Fictional'])->save();
        $original = $p->id;
        $p->user_id = null;
        $p->save();
        $this->seed(DevelopmentAuthSeeder::class);
        $this->assertSame($original, $this->owner->practitioners()->first()->id);
        foreach ([$c, $plan, $d] as $record) {
            $this->assertEquals($original, $record->fresh()->practitioner_id);
        }
    }

    public function test_login_and_logout_keep_csrf_enforced()
    {
        $this->productionConfiguration();
        $this->post('/en/login',['email' => DevelopmentAuthSeeder::EMAIL, 'password' => DevelopmentAuthSeeder::PASSWORD])->assertStatus(419);
        $this->actingAs($this->owner)->post('/en/logout')->assertStatus(419);
    }
}
