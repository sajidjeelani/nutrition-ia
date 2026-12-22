<?php

namespace Tests\Feature;

use App\Services\Access\AccountLinks;
use App\Services\Audit\AuditLogger;
use App\Services\Security\EdgeConfiguration;
use App\Services\Security\ProductionSafety;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

final class EdgeProxyTest extends TestCase
{
    use RefreshDatabase;

    private const LB = '10.20.0.5';

    private const CLIENT = '203.0.113.9';

    /** Production-like app reached over plain HTTP on the backend, the way a TLS-terminating LB forwards. */
    private function behindEdge(array $edge = []): void
    {
        $this->productionConfiguration();
        config(['edge' => array_merge(['behind_load_balancer' => true, 'trusted_proxies' => '10.20.0.0/16', 'trusted_headers' => 'for,proto,port', 'origin_private' => false], $edge)]);
        URL::forceScheme(null);
        URL::forceRootUrl(null);
        $this->serverVariables = ['REMOTE_ADDR' => self::LB, 'HTTP_HOST' => 'seve.example', 'SERVER_NAME' => 'seve.example', 'SERVER_PORT' => 80];
    }

    /** Absolute backend URL, so the test client keeps the Host the load balancer forwarded. */
    private function at(string $path): string
    {
        return 'http://seve.example'.$path;
    }

    private function post_(string $path, array $data, array $headers): \Illuminate\Testing\TestResponse
    {
        return $this->withSession(['_token' => 'edge-csrf'])->withHeaders($headers)->post($this->at($path), $data + ['_token' => 'edge-csrf']);
    }

    private function viaProxy(array $headers = []): array
    {
        return array_merge(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Port' => '443', 'X-Forwarded-For' => self::CLIENT], $headers);
    }

    public function test_trusted_load_balancer_https_is_recognised_with_secure_urls_cookies_and_headers(): void
    {
        $this->behindEdge();
        $response = $this->withHeaders($this->viaProxy())->get($this->at('/en/forgot-password'))->assertOk();
        $response->assertSee('action="https://seve.example/en/forgot-password"', false);
        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        $this->assertTrue($response->getCookie(config('session.cookie'), false)->isSecure());
        // Bearer links (reset, verification, invitations) never depend on request headers.
        $this->assertStringStartsWith('https://seve.example/en/reset-password/', app(AccountLinks::class)->url('identity.password.reset', ['locale' => 'en', 'token' => str_repeat('a', 64)]));
        $this->assertStringStartsWith('https://seve.example/en/team/activate/', app(AccountLinks::class)->url('team.activate', ['locale' => 'en', 'token' => str_repeat('a', 64)]));
    }

    public function test_spoofed_forwarded_headers_from_an_untrusted_source_are_ignored(): void
    {
        $this->behindEdge();
        $this->serverVariables['REMOTE_ADDR'] = '198.51.100.7'; // direct to origin, bypassing the LB
        $this->withHeaders($this->viaProxy(['X-Forwarded-For' => '192.0.2.1']))->get($this->at('/en/forgot-password'))
            ->assertStatus(503)->assertHeaderMissing('Strict-Transport-Security');

        // Same spoof with no edge mode configured: nothing is trusted either.
        $this->behindEdge(['behind_load_balancer' => false, 'trusted_proxies' => '']);
        $this->withHeaders($this->viaProxy())->get($this->at('/en/forgot-password'))->assertStatus(503);
    }

    public function test_misconfigured_edge_fails_closed_and_is_reported(): void
    {
        foreach ([
            [['trusted_proxies' => ''], 'trusted_proxies_missing'],
            [['trusted_proxies' => '*'], 'trusted_proxies_wildcard_unjustified'],
            [['trusted_proxies' => '0.0.0.0/0'], 'trusted_proxies_invalid'],
            [['trusted_proxies' => '10.20.0.0/99'], 'trusted_proxies_invalid'],
            [['trusted_proxies' => 'not-an-ip'], 'trusted_proxies_invalid'],
            [['trusted_headers' => 'for'], 'trusted_proxy_headers_incomplete'],
            [['trusted_headers' => 'for,proto,prefix'], 'trusted_proxy_headers_invalid'],
        ] as [$edge, $issue]) {
            $this->behindEdge($edge);
            $this->assertContains($issue, app(ProductionSafety::class)->issues());
            $this->assertSame([], app(EdgeConfiguration::class)->proxies());
            $this->withHeaders($this->viaProxy())->get($this->at('/en/forgot-password'))->assertStatus(503);
        }
        // Wildcard is accepted only with the explicit private-origin declaration.
        $this->behindEdge(['trusted_proxies' => '*', 'origin_private' => true]);
        $this->assertSame([], app(EdgeConfiguration::class)->issues());
        $this->assertSame('load_balancer_wildcard', app(EdgeConfiguration::class)->mode());
        $this->withHeaders($this->viaProxy())->get($this->at('/en/forgot-password'))->assertOk();
        // Proxy addresses without declaring edge mode are inconsistent.
        $this->behindEdge(['behind_load_balancer' => false]);
        $this->assertContains('trusted_proxies_without_edge_mode', app(ProductionSafety::class)->issues());
    }

    public function test_local_development_needs_no_proxy_configuration(): void
    {
        config(['edge.behind_load_balancer' => false, 'edge.trusted_proxies' => '']);
        $this->assertSame([], app(EdgeConfiguration::class)->issues());
        $this->assertSame('direct', app(EdgeConfiguration::class)->mode());
        $this->get($this->at('/en/forgot-password'))->assertOk();
    }

    public function test_forwarded_host_is_not_trusted_by_default_and_never_bypasses_canonical_host(): void
    {
        $this->behindEdge();
        $this->withHeaders($this->viaProxy(['X-Forwarded-Host' => 'evil.example']))->get($this->at('/en/forgot-password'))
            ->assertOk()->assertSee('https://seve.example/en/forgot-password', false)->assertDontSee('evil.example');

        $this->behindEdge(['trusted_headers' => 'for,proto,port,host']);
        $this->withHeaders($this->viaProxy(['X-Forwarded-Host' => 'evil.example']))->get($this->at('/en/forgot-password'))->assertStatus(400);
        $this->withHeaders($this->viaProxy(['X-Forwarded-Host' => 'seve.example']))->get($this->at('/en/forgot-password'))->assertOk();
    }

    public function test_audit_client_ip_comes_from_trusted_proxy_only(): void
    {
        $this->behindEdge();
        $logger = app(AuditLogger::class);
        // The LB appends the real client after any value the client supplied itself.
        $this->post_('/en/forgot-password', ['email' => 'nobody@seve.example'], $this->viaProxy(['X-Forwarded-For' => '192.0.2.1, '.self::CLIENT]))->assertRedirect();
        $hash = DB::table('audit_events')->where('action', 'authentication.password_reset_requested')->latest('occurred_at')->value('ip_hash');
        $this->assertSame($logger->fingerprint('ip:'.self::CLIENT), $hash);
        $this->assertStringNotContainsString(self::CLIENT, DB::table('audit_events')->get()->toJson());

        // Untrusted direct request: production gate refuses it, so check the derived address directly.
        $request = \Illuminate\Http\Request::create('http://seve.example/en/forgot-password', 'GET', server: ['REMOTE_ADDR' => '198.51.100.7', 'HTTP_X_FORWARDED_FOR' => '192.0.2.1']);
        (new \App\Http\Middleware\TrustEdgeProxies)->handle($request, fn () => response('ok'));
        $this->assertSame('198.51.100.7', $request->ip());
        $this->assertFalse($request->isSecure());
    }

    public function test_rate_limits_use_real_client_ip_and_cannot_be_bypassed_by_spoofing(): void
    {
        $this->behindEdge();
        $attempt = fn (string $forwardedFor) => $this->post_('/en/forgot-password', ['email' => 'nobody@seve.example'], $this->viaProxy(['X-Forwarded-For' => $forwardedFor]));
        // Spoofed left-most values change on every attempt; the LB-appended client address does not.
        for ($i = 1; $i <= 5; $i++) {
            $attempt('192.0.2.'.$i.', '.self::CLIENT)->assertRedirect();
        }
        $attempt('192.0.2.99, '.self::CLIENT)->assertStatus(429);
        // A different real client behind the same LB has its own budget (no collapse to the LB IP).
        $attempt('203.0.113.50')->assertRedirect();
    }

    public function test_security_check_reports_edge_and_onboarding_status_without_addresses(): void
    {
        config(['edge.behind_load_balancer' => true, 'edge.trusted_proxies' => '10.20.0.0/16', 'edge.trusted_headers' => 'for,proto,port']);
        $this->artisan('seve:security-check')
            ->expectsOutputToContain('Edge mode: load_balancer')
            ->expectsOutputToContain('Trusted proxy entries: 1')
            ->expectsOutputToContain('Trusted forwarded headers: for,proto,port')
            ->expectsOutputToContain('Staff invitation onboarding: development')
            ->doesntExpectOutputToContain('10.20.0.0')
            ->assertSuccessful();
    }
}
