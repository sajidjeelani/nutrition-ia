<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Services\Security\ProductionSafety;
final class SecurityCheck extends Command
{
    protected $signature = 'seve:security-check';
    protected $description = 'Read-only security configuration diagnostics; never outputs secrets';
    public function handle(ProductionSafety $safety, \App\Services\Security\ProductionReadiness $readiness): int
    {
        $this->line('Environment: '.app()->environment());
        $this->line('Database driver: '.config('database.default'));
        $this->line('Session driver: '.config('session.driver'));
        $this->line('Cache driver: '.config('cache.stores.'.config('cache.default').'.driver'));
        $this->line('Limiter driver: '.config('cache.stores.'.(config('cache.limiter') ?: config('cache.default')).'.driver'));
        $this->line('Queue driver: '.config('queue.default'));
        $this->line('Multi-instance declared: '.(config('runtime.multi_instance') ? 'yes' : 'no'));
        $this->line('Scheduler heartbeat enabled: '.(config('runtime.scheduler_enabled') ? 'yes' : 'no'));
        $this->line('Privacy contact configured: '.(config('privacy.contact_name') && filter_var(config('privacy.contact_email'), FILTER_VALIDATE_EMAIL) ? 'yes' : 'no'));
        $this->line('Privacy export configuration: '.(app(\App\Services\Privacy\PrivateExports::class)->issues() ? 'incomplete' : 'safe local configuration'));
        foreach ($safety->issues() as $issue) $this->warn($issue);
        foreach ($readiness->issues() as $issue) $this->warn($issue);
        $this->line('Staff MFA required: '.(config('mfa.staff_required')?'yes':'no'));
        $this->line('Verified staff email required: '.(config('mfa.verified_email_required')?'yes':'no'));
        $this->line('Trusted-browser MFA window days: '.(int) config('mfa.trusted_device_days'));
        $this->line('Password reset expiry minutes: '.config('auth.passwords.users.expire'));
        $edge = app(\App\Services\Security\EdgeConfiguration::class);
        $this->line('Edge mode: '.$edge->mode());
        $this->line('Trusted proxy entries: '.count($edge->entries()));
        $this->line('Trusted forwarded headers: '.(implode(',', $edge->headerNames()) ?: 'none'));
        $this->line('Mail provider approved: '.(config('account-mail.status') === 'approved' ? 'yes' : 'no'));
        $this->line('Staff invitation onboarding: '.app(\App\Services\Access\StaffOnboarding::class)->mode());
        $this->line('Staff invitation expiry hours: '.(int) config('team.invitation_hours'));
        $this->line('Canonical host configured: '.(parse_url(config('app.url'),PHP_URL_HOST)?'yes':'no'));
        $this->line('MFA encryption key configured: '.(config('app.key')?'yes':'no'));
        foreach(app(\App\Services\Access\AccountMail::class)->issues() as $issue) $this->warn($issue);
        $this->line('AI globally enabled: '.(config('ai.enabled') === true ? 'yes' : 'no'));
        $this->line('Readiness declarations require documentary and operational verification; no external probe was made.');
        try {
            $fixtures = \App\Models\User::where('email','like','%@example.test')->exists();
            $this->line('Fictional identities present: '.($fixtures?'yes':'no'));
        } catch (\Throwable) { $this->warn('Database inventory unavailable'); $fixtures = true; }
        $safe = !$safety->issues() && !$readiness->issues() && !$fixtures;
        $this->line($safe ? 'Production configuration checks passed; this is not a readiness certification.' : 'Production deployment checks incomplete. Local development may continue.');
        return $safe || app()->environment('local','testing') ? self::SUCCESS : self::FAILURE;
    }
}
