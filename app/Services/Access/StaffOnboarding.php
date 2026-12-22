<?php

namespace App\Services\Access;

use App\Services\Security\EdgeConfiguration;

/**
 * Which staff-onboarding channel is available.
 *  - development: local/testing only; the invitation link is shown on screen, no email is sent.
 *  - email: production invitations delivered through approved transactional email.
 *  - unavailable: anything else. Nothing is created; no link is ever shown as a workaround.
 */
final class StaffOnboarding
{
    public function development(): bool
    {
        return app()->environment('local', 'testing') && config('security.invitation_sender') === 'development';
    }

    /** Bounded codes explaining why email invitations cannot be offered. */
    public function issues(): array
    {
        $issues = app(AccountMail::class)->issues();
        if (! config('mfa.staff_required')) $issues[] = 'staff_mfa_required';
        $host = config('production.canonical_host');
        if (! is_string($host) || $host === '' || $host !== parse_url((string) config('app.url'), PHP_URL_HOST)) $issues[] = 'canonical_host_unconfirmed';
        array_push($issues, ...app(EdgeConfiguration::class)->issues());

        return array_values(array_unique($issues));
    }

    public function mode(): string
    {
        if ($this->development()) return 'development';

        return $this->issues() ? 'unavailable' : 'email';
    }
}
