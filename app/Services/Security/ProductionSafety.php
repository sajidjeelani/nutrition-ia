<?php
namespace App\Services\Security;
final class ProductionSafety
{
    public function hasDevelopmentIdentities(): bool
    {
        try { return \App\Models\User::where('email','like','%@example.test')->exists(); }
        catch (\Throwable) { return true; }
    }
    public function issues(): array
    {
        $issues = [];
        if (!config('mfa.staff_required')) $issues[]='staff_mfa_required';
        if (!config('mfa.verified_email_required')) $issues[]='staff_verified_email_required';
        if ((int) config('mfa.trusted_device_days') > 30) $issues[]='mfa_trusted_device_window_too_long';
        if (config('app.debug')) $issues[] = 'debug_enabled';
        if (! str_starts_with((string) config('app.url'), 'https://')) $issues[] = 'https_url_required';
        if (! config('security.https_required')) $issues[] = 'https_required';
        if (! config('session.secure')) $issues[] = 'secure_cookie_required';
        if (! config('session.http_only')) $issues[] = 'http_only_required';
        if (! in_array(config('session.same_site'), ['lax', 'strict'], true)) $issues[] = 'same_site_required';
        if (in_array(config('session.driver'), ['array', 'cookie'], true)) $issues[] = 'server_session_required';
        if (config('security.development_routes')) $issues[] = 'development_routes_enabled';
        if (config('security.invitation_sender') === 'development') $issues[] = 'development_sender_enabled';
        if (config('security.provider_mock')) $issues[] = 'provider_mock_enabled';
        if (! config('security.audit_enabled')) $issues[] = 'audit_disabled';
        if (is_file(public_path('hot'))) $issues[] = 'vite_hot_file_present';
        array_push($issues, ...app(EdgeConfiguration::class)->issues());
        array_push($issues, ...app(DistributedRuntime::class)->issues());
        array_push($issues, ...app(\App\Services\Privacy\PrivateExports::class)->issues());
        return $issues;
    }
}
