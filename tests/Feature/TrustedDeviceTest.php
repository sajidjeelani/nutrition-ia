<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DevelopmentAuthSeeder;
use Database\Seeders\DevelopmentClinicalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class TrustedDeviceTest extends TestCase
{
    use RefreshDatabase;

    private const CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36';

    private User $owner;

    private array $codes;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->seed([DevelopmentClinicalSeeder::class, DevelopmentAuthSeeder::class]);
        $this->owner = User::where('email', DevelopmentAuthSeeder::EMAIL)->firstOrFail();
        $this->withHeader('User-Agent', self::CHROME);
        $this->actingAs($this->owner)->post('/en/account/security/password-confirm', ['current_password' => DevelopmentAuthSeeder::PASSWORD])->assertRedirect();
        $this->post('/en/account/security/enroll')->assertRedirect();
        $secret = Crypt::decrypt($this->owner->fresh()->two_factor_secret);
        $this->codes = $this->post('/en/account/security/confirm', ['code' => app(\PragmaRX\Google2FA\Google2FA::class)->getCurrentOtp($secret)])->assertOk()->viewData('codes');
        $this->post('/en/account/security/acknowledge', ['acknowledged' => 1])->assertRedirect();
        $this->owner->refresh();
        $this->signOut();
    }

    private function signOut(): void
    {
        Auth::logout();
        session()->flush();
        $this->defaultCookies = [];
    }

    private function password(): \Illuminate\Testing\TestResponse
    {
        return $this->post('/en/login', ['email' => $this->owner->email, 'password' => DevelopmentAuthSeeder::PASSWORD]);
    }

    /** Pass the challenge with a recovery code and return the trust cookie value, if any. */
    private function challenge(int $code, bool $trust = true): ?string
    {
        $this->password()->assertRedirect(route('identity.challenge.show', ['locale' => 'en']));
        $response = $this->post('/en/two-factor-challenge', array_filter(['code' => $this->codes[$code], 'trust_device' => $trust ? '1' : null]))->assertRedirect();
        $this->assertAuthenticatedAs($this->owner);

        return $response->getCookie(config('mfa.trusted_device_cookie'))?->getValue();
    }

    public function test_trusted_browser_skips_challenge_and_stores_only_hashes(): void
    {
        foreach (['fr', 'en'] as $locale) {
            $this->password();
            $this->get('/'.$locale.'/two-factor-challenge')->assertOk()->assertSee('name="trust_device"', false);
            $this->signOut();
        }
        $token = $this->challenge(0);
        $this->assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', $token);
        $row = DB::table('trusted_devices')->first();
        $this->assertSame(hash('sha256', $token), $row->token_hash);
        $this->assertStringNotContainsString($token, DB::table('trusted_devices')->get()->toJson().DB::table('audit_events')->get()->toJson());
        $this->assertSame(1, DB::table('audit_events')->where('action', 'security.mfa_device_trusted')->count());

        $this->signOut();
        $this->withCookie(config('mfa.trusted_device_cookie'), $token);
        $this->password()->assertRedirect(route('access.home', ['locale' => 'en']));
        $this->assertAuthenticatedAs($this->owner);
        $this->get('/en/nutritionist/patients')->assertSuccessful();
        $this->assertSame(1, DB::table('audit_events')->where('action', 'security.mfa_trusted_device_used')->count());
        $this->assertCount(7, $this->owner->fresh()->recoveryCodes());
    }

    public function test_cookie_is_http_only_encrypted_and_bounded(): void
    {
        $token = $this->challenge(0);
        $this->signOut();
        $this->password(); // trusted: logs straight in, so sign out and force a fresh challenge from this browser
        $this->signOut();
        DB::table('trusted_devices')->update(['security_stamp' => str_repeat('0', 64)]);
        $this->withCookie(config('mfa.trusted_device_cookie'), $token);
        $this->password()->assertRedirect(route('identity.challenge.show', ['locale' => 'en']));
        $response = $this->post('/en/two-factor-challenge', ['code' => $this->codes[1], 'trust_device' => '1']);
        $cookie = $response->getCookie(config('mfa.trusted_device_cookie'), false);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', strtolower((string) $cookie->getSameSite()));
        $this->assertDoesNotMatchRegularExpression('/\A[a-f0-9]{64}\z/', $cookie->getValue());
        $this->assertLessThanOrEqual(now()->addDays(30)->addMinute()->getTimestamp(), $cookie->getExpiresTime());
        // Re-trusting the same browser replaces its previous row.
        $this->assertSame(1, DB::table('trusted_devices')->count());
    }

    public function test_unticked_box_does_not_trust(): void
    {
        $this->assertNull($this->challenge(0, false));
        $this->assertSame(0, DB::table('trusted_devices')->count());
        $this->signOut();
        $this->password()->assertRedirect(route('identity.challenge.show', ['locale' => 'en']));
        $this->assertGuest();
    }

    public function test_other_browser_other_user_and_tampered_cookie_still_challenge(): void
    {
        $token = $this->challenge(0);
        $this->signOut();
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_5) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Safari/605.1.15')
            ->withCookie(config('mfa.trusted_device_cookie'), $token);
        $this->password()->assertRedirect(route('identity.challenge.show', ['locale' => 'en']));
        $this->assertGuest();

        $this->signOut();
        $this->withHeader('User-Agent', self::CHROME)->withCookie(config('mfa.trusted_device_cookie'), str_repeat('a', 64));
        $this->password()->assertRedirect(route('identity.challenge.show', ['locale' => 'en']));
        $this->assertGuest();

        // A token issued to another account never satisfies this account's second factor.
        $other = User::create(['name' => 'Other QA', 'email' => 'other.qa@example.test', 'password' => DevelopmentAuthSeeder::PASSWORD]);
        DB::table('trusted_devices')->update(['user_id' => $other->id]);
        $this->signOut();
        $this->withCookie(config('mfa.trusted_device_cookie'), $token);
        $this->password()->assertRedirect(route('identity.challenge.show', ['locale' => 'en']));
        $this->assertGuest();
    }

    public function test_browser_version_update_keeps_trust(): void
    {
        $token = $this->challenge(0);
        $this->signOut();
        $this->withHeader('User-Agent', str_replace('142.0.0.0', '143.0.7499.40', self::CHROME))->withCookie(config('mfa.trusted_device_cookie'), $token);
        $this->password()->assertRedirect(route('access.home', ['locale' => 'en']));
        $this->assertAuthenticatedAs($this->owner);
    }

    public function test_expiry_password_reset_revocation_and_disable_end_trust(): void
    {
        $token = $this->challenge(0);
        $this->signOut();
        $this->travel(31)->days();
        $this->withCookie(config('mfa.trusted_device_cookie'), $token);
        $this->password()->assertRedirect(route('identity.challenge.show', ['locale' => 'en']));
        $this->travelBack();

        $this->signOut();
        $token = $this->challenge(1);
        $this->owner->forceFill(['password' => DevelopmentAuthSeeder::PASSWORD])->save(); // new hash, same secret
        $this->signOut();
        $this->withCookie(config('mfa.trusted_device_cookie'), $token);
        $this->password()->assertRedirect(route('identity.challenge.show', ['locale' => 'en']));

        $this->signOut();
        $token = $this->challenge(2);
        $this->get('/en/account/security')->assertOk()->assertSee(__('identity.revoke_devices'));
        $this->post('/en/account/security/trusted-devices/revoke')->assertRedirect(route('identity.mfa.show', ['locale' => 'en']));
        $this->assertSame(0, DB::table('trusted_devices')->where('user_id', $this->owner->id)->count());
        $this->assertSame(1, DB::table('audit_events')->where('action', 'security.mfa_trusted_devices_revoked')->count());
        $this->signOut();
        $this->withCookie(config('mfa.trusted_device_cookie'), $token);
        $this->password()->assertRedirect(route('identity.challenge.show', ['locale' => 'en']));

        $this->signOut();
        $this->challenge(3);
        $this->post('/en/account/security/password-confirm', ['current_password' => DevelopmentAuthSeeder::PASSWORD]);
        $this->post('/en/account/security/change', ['operation' => 'disable', 'code' => $this->codes[4]])->assertRedirect();
        $this->assertSame(0, DB::table('trusted_devices')->where('user_id', $this->owner->id)->count());
    }

    public function test_remembered_session_restore_on_trusted_browser_needs_no_step_up(): void
    {
        $token = $this->challenge(0);
        session()->forget('security.mfa_stamp'); // simulate an expired session restored by the remember-me cookie
        $this->withCookie(config('mfa.trusted_device_cookie'), $token);
        $this->get('/en/nutritionist/patients')->assertSuccessful();

        session()->forget('security.mfa_stamp');
        $this->withCookie(config('mfa.trusted_device_cookie'), str_repeat('b', 64));
        $this->get('/en/nutritionist/patients')->assertRedirect(route('identity.mfa.show', ['locale' => 'en']));
    }

    public function test_feature_can_be_disabled_and_production_caps_window(): void
    {
        config(['mfa.trusted_device_days' => 0]);
        $this->password();
        $this->get('/en/two-factor-challenge')->assertOk()->assertDontSee('name="trust_device"', false);
        $this->post('/en/two-factor-challenge', ['code' => $this->codes[0], 'trust_device' => '1'])->assertRedirect();
        $this->assertSame(0, DB::table('trusted_devices')->count());

        config(['mfa.trusted_device_days' => 31]);
        $this->assertContains('mfa_trusted_device_window_too_long', app(\App\Services\Security\ProductionSafety::class)->issues());
        config(['mfa.trusted_device_days' => 30]);
        $this->assertNotContains('mfa_trusted_device_window_too_long', app(\App\Services\Security\ProductionSafety::class)->issues());
    }
}
