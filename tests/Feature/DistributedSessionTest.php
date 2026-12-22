<?php

namespace Tests\Feature;

use App\Models\Practice;
use App\Models\PracticeMembership;
use App\Models\User;
use App\Services\Access\TrustedDevices;
use Database\Seeders\DevelopmentAuthSeeder;
use Database\Seeders\DevelopmentClinicalSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Fresh native session managers and guards share SQLite, never file state or WAMP. */
final class DistributedSessionTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->seed([DevelopmentClinicalSeeder::class, DevelopmentAuthSeeder::class]);
        $this->owner = User::where('email', DevelopmentAuthSeeder::EMAIL)->firstOrFail();
        Schema::create('runtime_sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity');
        });
        config(['session.driver' => 'database', 'session.connection' => 'sqlite', 'session.table' => 'runtime_sessions', 'session.encrypt' => true]);
        $this->node();
    }

    private function node(?string $id = null): void
    {
        Auth::forgetGuards();
        $this->app->forgetInstance(StartSession::class);
        $manager = new SessionManager($this->app);
        $this->app->instance('session', $manager);
        $this->app->instance('session.store', $manager->driver());
        if ($id) {
            $this->withCookie(config('session.cookie'), $id);
        }
    }

    public function test_login_practice_selection_and_password_invalidation_across_nodes(): void
    {
        $this->post('/en/login', ['email' => $this->owner->email, 'password' => DevelopmentAuthSeeder::PASSWORD])->assertRedirect();
        $id = session()->getId();
        $this->node($id);
        $this->get('/en/nutritionist/patients')->assertOk();
        $this->assertAuthenticatedAs($this->owner);
        $membership = $this->owner->memberships()->firstOrFail();
        $other = Practice::create(['name' => 'Second fictional practice', 'slug' => 'distributed-second', 'default_locale' => 'fr', 'timezone' => 'Europe/Paris', 'status' => 'active']);
        $extra = new PracticeMembership(['role' => 'practitioner', 'status' => 'active']);
        $extra->practice_id = $other->id;
        $extra->user_id = $this->owner->id;
        $extra->save();
        $this->post('/en/practice/choose', ['membership' => $membership->public_id])->assertRedirect();
        $selected = session()->getId();
        $this->assertNotSame($id, $selected);
        $this->node($selected);
        $this->get('/en/nutritionist/patients')->assertOk();
        $this->assertSame($membership->practice_id, session('current_practice_id'));
        $this->owner->forceFill(['password' => Hash::make('Fictional-change-not-real')])->save();
        $this->node(session()->getId());
        $this->get('/en/nutritionist/patients')->assertRedirect();
        $this->assertGuest();
    }

    public function test_membership_revocation_is_revalidated_on_the_other_node(): void
    {
        $this->post('/en/login', ['email' => $this->owner->email, 'password' => DevelopmentAuthSeeder::PASSWORD]);
        $this->node(session()->getId());
        $this->get('/en/nutritionist/patients')->assertOk();
        $id = session()->getId();
        $this->owner->memberships()->update(['status' => 'inactive']);
        $this->node($id);
        $this->get('/en/nutritionist/patients')->assertForbidden();
    }

    public function test_pending_mfa_transfers_to_node_b_without_authenticating_early(): void
    {
        $code = 'fictional-recovery-code';
        $this->owner->forceFill(['two_factor_secret' => Crypt::encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_recovery_codes' => Crypt::encrypt(json_encode([$code])), 'two_factor_confirmed_at' => now(), 'two_factor_recovery_acknowledged_at' => now()])->save();
        $this->post('/en/login', ['email' => $this->owner->email, 'password' => DevelopmentAuthSeeder::PASSWORD])->assertRedirect(route('identity.challenge.show', ['locale' => 'en']));
        $this->assertGuest();
        $pending = session('security.pending');
        $this->node(session()->getId());
        $this->get('/en/two-factor-challenge')->assertOk();
        $this->assertSame($pending, session('security.pending'));
        $this->assertGuest();
        $this->post('/en/two-factor-challenge', ['code' => $code])->assertRedirect();
        $this->assertAuthenticatedAs($this->owner);
        $this->assertSame([], $this->owner->fresh()->recoveryCodes());
    }

    public function test_clinical_validation_does_not_persist_patient_input_in_shared_sessions(): void
    {
        $this->post('/en/login', ['email' => $this->owner->email, 'password' => DevelopmentAuthSeeder::PASSWORD]);
        $this->post('/en/nutritionist/patients', ['first_name' => 'FICTIONAL-CLINICAL-INPUT', 'last_name' => '', 'preferred_language' => 'fr', 'status' => 'active'])->assertSessionHasErrors('last_name')->assertSessionMissing('_old_input');
        $this->assertStringNotContainsString('FICTIONAL-CLINICAL-INPUT', DB::table('runtime_sessions')->get()->toJson());
    }

    public function test_trusted_browser_is_read_from_database_in_a_fresh_service_context(): void
    {
        $this->owner->forceFill(['two_factor_secret' => Crypt::encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_confirmed_at' => now(), 'two_factor_recovery_acknowledged_at' => now()])->save();
        $request = Request::create('/en/login');
        $request->headers->set('User-Agent', 'Fictional QA Browser');
        $a = new TrustedDevices;
        $a->trust($request, $this->owner);
        $token = app('cookie')->getQueuedCookies()[0]->getValue();
        $request->cookies->set(config('mfa.trusted_device_cookie'), $token);
        $this->node();
        $b = new TrustedDevices;
        $this->assertTrue($b->trusts($request, $this->owner->fresh()));
        $this->assertDatabaseCount('trusted_devices', 1);
        $this->assertStringNotContainsString($token, DB::table('trusted_devices')->get()->toJson());
    }

    public function test_unavailable_session_backend_cannot_run_the_authenticated_action(): void
    {
        $this->withoutExceptionHandling();
        $manager = new SessionManager($this->app);
        $handler = \Mockery::mock(\SessionHandlerInterface::class);
        $handler->shouldReceive('read')->andThrow(new \RuntimeException('isolated session failure'));
        $manager->extend('unavailable', fn () => $handler);
        config(['session.driver' => 'unavailable']);
        $this->app->instance('session', $manager);
        $this->app->instance('session.store', $manager->driver());
        $this->app->forgetInstance(StartSession::class);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('isolated session failure');
        $this->get('/en/nutritionist/patients');
    }
}
