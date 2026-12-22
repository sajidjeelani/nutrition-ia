<?php

namespace App\Services\Access;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;

/**
 * "Trust this browser" for staff second-factor verification.
 *
 * A browser that completed the second factor may skip it on later logins until the trust expires.
 * The raw token exists only in an encrypted HTTP-only cookie; the database keeps its SHA-256 hash.
 * Trust is bound to the browser family/OS (version numbers ignored) and to the account's password,
 * TOTP secret and email, so a password change/reset or MFA disable/re-enrollment revokes it implicitly.
 */
final class TrustedDevices
{
    public function enabled(): bool
    {
        return (int) config('mfa.trusted_device_days') > 0;
    }

    /** Stamp that changes whenever trust must end. Recovery-code use/regeneration deliberately excluded. */
    public function stamp(User $user): string
    {
        return hash('sha256', 'trusted-device|'.$user->password.'|'.$user->two_factor_secret.'|'.$user->email);
    }

    /** Browser family + OS with version numbers removed, so routine browser updates keep trust. */
    public function agentHash(Request $r): string
    {
        $agent = preg_replace('/\d+([._]\d+)*/', '', (string) $r->userAgent());

        return hash('sha256', 'agent|'.strtolower(trim((string) $agent)));
    }

    public function trusts(Request $r, User $user): bool
    {
        if (! $this->enabled() || ! app(AccountIdentity::class)->confirmed($user)) {
            return false;
        }
        $token = $r->cookie(config('mfa.trusted_device_cookie'));
        if (! is_string($token) || ! preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return false;
        }
        $device = DB::table('trusted_devices')->where('token_hash', hash('sha256', $token))->first();
        $valid = $device && (int) $device->user_id === $user->id && now()->lt($device->expires_at)
            && hash_equals($device->agent_hash, $this->agentHash($r))
            && hash_equals($device->security_stamp, $this->stamp($user));
        if ($valid) {
            DB::table('trusted_devices')->where('id', $device->id)->update(['last_used_at' => now()]);
        }

        return $valid;
    }

    public function trust(Request $r, User $user): void
    {
        if (! $this->enabled()) {
            return;
        }
        $token = bin2hex(random_bytes(32));
        $days = (int) config('mfa.trusted_device_days');
        DB::transaction(function () use ($r, $user, $token, $days) {
            // Replace this browser's previous token and drop expired or excess rows.
            $previous = $r->cookie(config('mfa.trusted_device_cookie'));
            if (is_string($previous) && preg_match('/\A[a-f0-9]{64}\z/', $previous)) {
                DB::table('trusted_devices')->where('token_hash', hash('sha256', $previous))->delete();
            }
            DB::table('trusted_devices')->where('user_id', $user->id)->where('expires_at', '<=', now())->delete();
            $keep = (int) config('mfa.trusted_device_limit') - 1;
            $excess = DB::table('trusted_devices')->where('user_id', $user->id)->orderByDesc('created_at')->orderByDesc('id')->pluck('id')->slice(max(0, $keep));
            if ($excess->isNotEmpty()) {
                DB::table('trusted_devices')->whereIn('id', $excess)->delete();
            }
            DB::table('trusted_devices')->insert([
                'user_id' => $user->id, 'token_hash' => hash('sha256', $token), 'agent_hash' => $this->agentHash($r),
                'security_stamp' => $this->stamp($user), 'browser_summary' => $this->browser($r),
                'expires_at' => now()->addDays($days), 'last_used_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            app(AuditLogger::class)->record('security.mfa_device_trusted', $user, actor: $user);
        });
        Cookie::queue(Cookie::make(config('mfa.trusted_device_cookie'), $token, $days * 1440, '/', config('session.domain'), (bool) config('session.secure'), true, false, 'lax'));
    }

    /** Number of currently valid trusted browsers for the account page. */
    public function count(User $user): int
    {
        return DB::table('trusted_devices')->where('user_id', $user->id)->where('expires_at', '>', now())
            ->where('security_stamp', $this->stamp($user))->count();
    }

    public function revokeAll(User $user): void
    {
        DB::table('trusted_devices')->where('user_id', $user->id)->delete();
        Cookie::queue(Cookie::forget(config('mfa.trusted_device_cookie'), '/', config('session.domain')));
    }

    private function browser(Request $r): string
    {
        $ua = (string) $r->userAgent();

        return str_contains($ua, 'Edg/') ? 'Edge' : (str_contains($ua, 'Chrome/') ? 'Chrome' : (str_contains($ua, 'Firefox/') ? 'Firefox' : (str_contains($ua, 'Safari/') ? 'Safari' : 'Other')));
    }
}
