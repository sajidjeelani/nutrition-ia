<?php

namespace Tests\Feature;

use App\Mail\AccountMessage;
use App\Models\Practice;
use App\Models\PracticeMembership;
use App\Models\Practitioner;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Services\Access\AccountMail;
use App\Services\Access\StaffOnboarding;
use Database\Seeders\DevelopmentAuthSeeder;
use Database\Seeders\DevelopmentClinicalSeeder;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class StaffInvitationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Invited-Staff-2026!';

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->seed([DevelopmentClinicalSeeder::class, DevelopmentAuthSeeder::class]);
        $this->owner = User::where('email', DevelopmentAuthSeeder::EMAIL)->firstOrFail();
    }

    public function actingAs(Authenticatable $user, $guard = null)
    {
        session()->forget(['password_hash_web', 'current_practice_id', 'security.mfa_stamp']);

        return parent::actingAs($user, $guard);
    }

    private function signOut(): void
    {
        Auth::logout();
        session()->flush();
    }

    private function member(string $role, ?Practice $practice = null): User
    {
        $practice ??= $this->owner->memberships->first()->practice;
        $u = User::create(['name' => 'Fictional '.$role, 'email' => Str::uuid().'@example.test', 'password' => 'Another-Local-2026!', 'locale' => 'en']);
        $m = new PracticeMembership(['role' => $role, 'status' => 'active', 'joined_at' => now()]);
        $m->practice_id = $practice->id;
        $m->user_id = $u->id;
        $m->save();

        return $u;
    }

    private function invite(array $overrides = []): TestResponse
    {
        return $this->post('/en/practice/team/invitations', array_merge(['name' => 'Fictional Invitee', 'email' => ' New.Colleague@Example.TEST ', 'role' => 'practitioner', 'profession' => 'Dietitian', 'registration_number' => 'RPPS-FICTION-1', 'locale' => 'en'], $overrides));
    }

    private function token(TestResponse $response): string
    {
        $this->assertSame(1, preg_match('#/en/team/activate/([a-f0-9]{64})#', $response->getContent(), $m));

        return $m[1];
    }

    private function accept(string $token, string $password = self::PASSWORD): TestResponse
    {
        return $this->post('/en/team/activate/'.$token, ['password' => $password, 'password_confirmation' => $password]);
    }

    /** Production with approved mail declared; delivery outcomes are scripted per call. */
    private function emailMode(bool ...$outcomes): void
    {
        $this->productionConfiguration();
        config(['production.canonical_host' => 'seve.example']);
        $this->partialMock(AccountMail::class, function ($mock) use ($outcomes) {
            $mock->shouldReceive('issues')->andReturn([]);
            $mock->shouldReceive('sendInvitation')->times(count($outcomes))->andReturn(...$outcomes);
        });
    }

    public function test_owner_creates_development_invitation_storing_only_the_token_hash(): void
    {
        $response = $this->actingAs($this->owner)->invite()->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $response->assertSee(__('team.dev_title'));
        $token = $this->token($response);
        $invitation = StaffInvitation::firstOrFail();
        $this->assertSame(hash('sha256', $token), $invitation->token_hash);
        $this->assertSame('new.colleague@example.test', $invitation->email);
        $this->assertSame(['pending', 'development_link'], [$invitation->status, $invitation->delivery]);
        $this->assertEqualsWithDelta(now()->addHours(72)->getTimestamp(), $invitation->expires_at->getTimestamp(), 5);
        $this->assertSame(1, DB::table('audit_events')->where('action', 'team.invitation_created')->count());
        $everything = collect(['staff_invitations', 'audit_events', 'sessions'])->filter(fn ($t) => \Schema::hasTable($t))->map(fn ($t) => DB::table($t)->get()->toJson())->implode('');
        $this->assertStringNotContainsString($token, $everything.json_encode(session()->all()));
        $this->assertArrayNotHasKey('token_hash', $invitation->toArray());
        // The directory lists safe metadata only; the link is not shown again.
        $this->get('/en/practice/team')->assertOk()->assertSee('new.colleague@example.test')->assertSee(__('team.status_pending'))
            ->assertDontSee($token)->assertDontSee($invitation->token_hash);
        $log = storage_path('logs/laravel.log');
        if (is_file($log)) $this->assertStringNotContainsString($token, file_get_contents($log));
    }

    public function test_acceptance_creates_verified_member_and_profile_then_requires_mfa(): void
    {
        $token = $this->token($this->actingAs($this->owner)->invite());
        $this->signOut();
        config(['mfa.staff_required' => true, 'mfa.verified_email_required' => true]);

        $this->get('/en/team/activate/'.$token)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('new.colleague@example.test')->assertDontSee('name="email"', false);
        $this->accept($token, 'weak')->assertSessionHasErrors('password');
        $this->assertSame(0, User::where('email', 'new.colleague@example.test')->count());

        $this->accept($token)->assertRedirect(route('identity.mfa.show', ['locale' => 'en']));
        $user = User::where('email', 'new.colleague@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        $this->assertNotNull($user->email_verified_at);
        $practiceId = $this->owner->memberships->first()->practice_id;
        $membership = $user->memberships()->firstOrFail();
        $this->assertSame([$practiceId, 'practitioner', 'active'], [$membership->practice_id, $membership->role, $membership->status]);
        $profile = Practitioner::where('user_id', $user->id)->firstOrFail();
        $this->assertSame([$practiceId, 'Dietitian', 'RPPS-FICTION-1'], [$profile->practice_id, $profile->profession, $profile->registration_number]);
        $invitation = StaffInvitation::firstOrFail();
        $this->assertSame(['accepted', $user->id], [$invitation->status, $invitation->accepted_user_id]);
        $this->assertSame(1, DB::table('audit_events')->where('action', 'team.invitation_accepted')->where('actor_user_id', $user->id)->count());
        // No clinical or team access until MFA is confirmed; setup itself stays reachable.
        $this->get('/en/nutritionist/patients')->assertRedirect(route('identity.mfa.show', ['locale' => 'en']));
        $this->get('/en/account/security')->assertOk();

        // Single use: the same link cannot be accepted again.
        $this->signOut();
        $this->get('/en/team/activate/'.$token)->assertNotFound()->assertSee(__('team.invalid'));
        $this->accept($token)->assertNotFound();
        $this->assertSame(1, User::where('email', 'new.colleague@example.test')->count());
    }

    public function test_role_rules_for_owner_admin_and_practitioner(): void
    {
        $admin = $this->member('admin');
        $this->actingAs($admin)->invite(['role' => 'owner'])->assertForbidden();
        $this->invite(['role' => 'admin', 'email' => 'admin.invite@example.test', 'profession' => null])->assertOk();
        $this->invite(['role' => 'superuser', 'email' => 'x@example.test'])->assertSessionHasErrors('role');
        $this->invite(['role' => 'practitioner', 'email' => 'y@example.test', 'profession' => ''])->assertSessionHasErrors('profession');

        $practitioner = $this->member('practitioner');
        $this->actingAs($practitioner)->invite(['email' => 'z@example.test'])->assertForbidden();
        $this->get('/en/practice/team')->assertForbidden();

        $owner = $this->actingAs($this->owner)->invite(['role' => 'owner', 'email' => 'co.owner@example.test', 'profession' => null])->assertOk();
        $ownerInvite = StaffInvitation::where('email', 'co.owner@example.test')->firstOrFail();
        // Admins cannot revoke or reissue owner invitations.
        $this->actingAs($admin)->post('/en/practice/team/invitations/'.$ownerInvite->public_id.'/revoke')->assertForbidden();
        $this->post('/en/practice/team/invitations/'.$ownerInvite->public_id.'/reissue')->assertForbidden();
        $this->assertSame('pending', $ownerInvite->fresh()->status);
        $this->assertSame(['admin.invite@example.test', 'co.owner@example.test'], StaffInvitation::orderBy('email')->pluck('email')->all());

        // An owner invitation is unusable once its inviter is no longer an owner.
        $token = $this->token($owner);
        PracticeMembership::where('user_id', $this->owner->id)->update(['role' => 'admin']);
        $this->signOut();
        $this->get('/en/team/activate/'.$token)->assertNotFound();
    }

    public function test_admin_cannot_replace_an_owner_invitation_through_create(): void
    {
        $this->actingAs($this->owner)->invite(['role' => 'owner', 'email' => 'owner.pending@example.test', 'profession' => null])->assertOk();
        $original = StaffInvitation::where('email', 'owner.pending@example.test')->firstOrFail();
        $admin = $this->member('admin');

        $this->actingAs($admin)->invite(['role' => 'admin', 'email' => 'owner.pending@example.test', 'profession' => null])->assertForbidden();

        $this->assertSame('pending', $original->fresh()->status);
        $this->assertSame(1, StaffInvitation::where('email', 'owner.pending@example.test')->count());
        $this->assertSame(0, DB::table('audit_events')->where('action', 'team.invitation_revoked')->count());
    }

    public function test_expiry_revocation_and_reissue_invalidate_links(): void
    {
        $this->actingAs($this->owner);
        $first = $this->token($this->invite());
        $invitation = StaffInvitation::firstOrFail();
        $reissued = $this->post('/en/practice/team/invitations/'.$invitation->public_id.'/reissue')->assertOk()->assertSee(__('team.dev_title'));
        $second = $this->token($reissued);
        $this->assertNotSame($first, $second);
        $this->assertSame('revoked', $invitation->fresh()->status);
        $this->assertSame(1, StaffInvitation::where('status', 'pending')->count());

        $current = StaffInvitation::where('status', 'pending')->firstOrFail();
        $this->post('/en/practice/team/invitations/'.$current->public_id.'/revoke')->assertRedirect(route('team.index', ['locale' => 'en']));
        $this->assertSame('revoked', $current->fresh()->status);
        $this->post('/en/practice/team/invitations/'.$current->public_id.'/revoke')->assertStatus(409);
        $this->assertSame(2, DB::table('audit_events')->where('action', 'team.invitation_revoked')->count());

        $third = $this->token($this->invite(['email' => 'later@example.test']));
        $this->signOut();
        foreach ([$first, $second] as $old) $this->get('/en/team/activate/'.$old)->assertNotFound();
        $this->travel(73)->hours();
        $this->get('/en/team/activate/'.$third)->assertNotFound();
        $this->accept($third)->assertNotFound();
        $this->assertSame(0, User::where('email', 'later@example.test')->count());
        $this->travelBack();
        $this->actingAs($this->owner)->get('/en/practice/team')->assertSee(__('team.status_revoked'));
    }

    public function test_existing_accounts_are_never_linked_by_email(): void
    {
        $this->actingAs($this->owner)->invite(['email' => DevelopmentAuthSeeder::EMAIL])->assertSessionHasErrors('email');
        $this->assertSame(0, StaffInvitation::count());

        // An account created for the address after the invitation blocks acceptance.
        $token = $this->token($this->invite());
        User::create(['name' => 'Already there', 'email' => 'new.colleague@example.test', 'password' => 'Another-Local-2026!']);
        $this->signOut();
        $this->get('/en/team/activate/'.$token)->assertStatus(409)->assertSee(__('team.email_exists_activation'));
        $this->accept($token)->assertStatus(409);
        $this->assertSame(0, PracticeMembership::whereHas('user', fn ($q) => $q->where('email', 'new.colleague@example.test'))->count());
    }

    public function test_cross_practice_isolation(): void
    {
        $this->actingAs($this->owner)->invite();
        $invitation = StaffInvitation::firstOrFail();
        $other = Practice::create(['name' => 'Other fictional practice', 'slug' => Str::uuid(), 'status' => 'active', 'default_locale' => 'en', 'timezone' => 'Europe/Paris']);
        $otherAdmin = $this->member('admin', $other);
        $this->actingAs($otherAdmin)->get('/en/practice/team')->assertOk()->assertDontSee('new.colleague@example.test');
        $this->post('/en/practice/team/invitations/'.$invitation->public_id.'/revoke')->assertNotFound();
        $this->post('/en/practice/team/invitations/'.$invitation->public_id.'/reissue')->assertNotFound();
        $this->post('/en/practice/team/invitations/not-a-uuid/revoke')->assertNotFound();
        $this->assertSame('pending', $invitation->fresh()->status);
        // A payload cannot choose the practice: the invitation always belongs to the actor's practice.
        $this->invite(['email' => 'payload@example.test', 'practice_id' => $invitation->practice_id]);
        $this->assertSame($other->id, StaffInvitation::where('email', 'payload@example.test')->value('practice_id'));
    }

    public function test_production_without_approved_mail_fails_closed(): void
    {
        $this->actingAs($this->owner);
        $this->productionConfiguration();
        $this->assertSame('unavailable', app(StaffOnboarding::class)->mode());
        $this->assertContains('mail_provider_unapproved', app(StaffOnboarding::class)->issues());
        $this->get('/en/practice/team')->assertOk()->assertSee(__('team.unavailable'))->assertDontSee('team/invitations"', false)->assertDontSee(__('access.onboarding'));
        $this->withSession(['_token' => 'production-csrf'])->invite(['_token' => 'production-csrf'])->assertStatus(503);
        $this->assertSame(0, StaffInvitation::count());
    }

    public function test_production_email_delivery_success_and_failure(): void
    {
        $this->actingAs($this->owner);
        $this->emailMode(true, false);
        $this->assertSame('email', app(StaffOnboarding::class)->mode());
        $response = $this->withSession(['_token' => 'csrf'])->invite(['_token' => 'csrf'])->assertRedirect(route('team.index', ['locale' => 'en']));
        $this->assertDoesNotMatchRegularExpression('#team/activate/[a-f0-9]{64}#', $response->getContent().json_encode(session()->all()));
        $this->assertSame('email', StaffInvitation::firstOrFail()->delivery);
        $this->assertSame(1, DB::table('audit_events')->where('action', 'team.invitation_delivery_queued')->count());

        // Failed delivery redirects back (validation error) and leaves no pending invitation behind.
        $this->withSession(['_token' => 'csrf'])->invite(['_token' => 'csrf', 'email' => 'second@seve.example'])->assertRedirect();
        $this->assertSame(0, StaffInvitation::where('email', 'second@seve.example')->count());
        $this->assertSame(1, DB::table('audit_events')->where('action', 'team.invitation_delivery_failed')->count());
    }

    public function test_failed_delivery_reports_a_validation_error_to_the_inviter(): void
    {
        $this->actingAs($this->owner);
        config(['security.invitation_sender' => 'disabled', 'production.canonical_host' => parse_url(config('app.url'), PHP_URL_HOST)]);
        $this->partialMock(AccountMail::class, function ($mock) {
            $mock->shouldReceive('issues')->andReturn([]);
            $mock->shouldReceive('sendInvitation')->once()->andReturn(false);
        });
        config(['mfa.staff_required' => true]);
        $this->owner->forceFill(['email_verified_at' => now(), 'two_factor_secret' => \Illuminate\Support\Facades\Crypt::encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => \Illuminate\Support\Facades\Crypt::encrypt('[]'), 'two_factor_recovery_acknowledged_at' => now()])->save();
        session()->put('security.mfa_stamp', app(\App\Services\Access\AccountIdentity::class)->stamp($this->owner->fresh()));
        $this->assertSame('email', app(StaffOnboarding::class)->mode());
        $this->invite()->assertSessionHasErrors(['invitation' => __('team.delivery_failed')]);
        $this->assertSame(0, StaffInvitation::count());
    }

    public function test_invitation_email_content_is_minimal(): void
    {
        $html = (new AccountMessage('staff_invitation', 'fr', 'https://seve.example/fr/team/activate/'.str_repeat('c', 64), ['practice' => 'Cabinet Fictif', 'role' => 'Praticien']))->render();
        $this->assertStringContainsString('Cabinet Fictif', $html);
        $this->assertStringContainsString('Praticien', $html);
        $this->assertStringContainsString('72', $html);
        $this->assertStringContainsString('https://seve.example/fr/team/activate/', $html);
        foreach (['patient', 'consultation', '<img'] as $forbidden) $this->assertStringNotContainsStringIgnoringCase($forbidden, $html);
    }

    public function test_invitation_creation_is_rate_limited(): void
    {
        $this->actingAs($this->owner);
        for ($i = 1; $i <= 5; $i++) $this->invite(['email' => "rate$i@example.test"])->assertOk();
        $this->invite(['email' => 'rate6@example.test'])->assertStatus(429);
        $this->assertSame(5, StaffInvitation::count());
    }

    public function test_second_acceptance_and_revocation_race_are_refused(): void
    {
        $this->actingAs($this->owner);
        $token = $this->token($this->invite());
        $invitation = StaffInvitation::firstOrFail();
        $this->signOut();
        // Revoked between showing the form and submitting it.
        $this->get('/en/team/activate/'.$token)->assertOk();
        $invitation->update(['status' => 'revoked']);
        $this->accept($token)->assertNotFound();
        $invitation->update(['status' => 'pending']);
        $this->accept($token)->assertRedirect();
        $this->signOut();
        $this->accept($token)->assertNotFound();
        $this->assertSame(1, User::where('email', 'new.colleague@example.test')->count());
        $this->assertSame(1, PracticeMembership::whereHas('user', fn ($q) => $q->where('email', 'new.colleague@example.test'))->count());
    }
}
