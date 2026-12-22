<?php

namespace App\Services\Audit;

use App\Models\{AuditEvent, Patient, User};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AuditLogger
{
    public function fingerprint(string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('security.audit_hash_key'));
    }

    public function record(string $action, ?Model $resource = null, array $metadata = [], ?User $actor = null, bool $required = true): void
    {
        if (! in_array($action, config('audit.actions'), true)) { throw new \InvalidArgumentException('Unknown audit action.'); }
        // This narrow allowlist accepts no arbitrary string metadata or nested payloads.
        foreach ($metadata as $key => $value) {
            if ($key !== 'email_hash' || ! is_string($value) || ! preg_match('/\A[a-f0-9]{64}\z/', $value)) {
                throw new \InvalidArgumentException('Unsupported audit metadata.');
            }
        }
        $request = app()->bound('request') ? request() : null;
        $requestId = $request?->attributes->get('security_request_id');
        try {
        $actor ??= auth()->user();
        $practice = $resource?->practice_id;
        $patient = $resource instanceof Patient ? $resource->id : $resource?->patient_id;
        if (! $practice && $actor) {
            $membership = $actor->memberships()->where('status', 'active')->where('practice_id', session('current_practice_id'))->first();
            if (! $membership && $actor->memberships()->where('status', 'active')->count() === 1) { $membership = $actor->memberships()->where('status', 'active')->first(); }
            $linked = $actor->patient()->first();
            $practice = $membership?->practice_id ?? $linked?->practice_id;
            $patient ??= $linked?->id;
        }
        if ($patient && ! Patient::whereKey($patient)->where('practice_id', $practice)->exists()) { throw new \InvalidArgumentException('Invalid audit scope.'); }
        $type = $resource ? Str::snake(class_basename($resource)) : null;
        $id = $resource ? (string) ($resource->public_id ?? $resource->getKey()) : null;
        if ($id !== null && ! preg_match('/\A[a-zA-Z0-9-]{1,80}\z/', $id)) { throw new \InvalidArgumentException('Invalid audit resource reference.'); }
        $ua = $request?->userAgent() ?? '';
        $browser = str_contains($ua, 'Edg/') ? 'Edge' : (str_contains($ua, 'Chrome/') ? 'Chrome' : (str_contains($ua, 'Firefox/') ? 'Firefox' : (str_contains($ua, 'Safari/') ? 'Safari' : 'Other')));
        $eventKey = hash('sha256', ($requestId ?? Str::uuid()).'|'.$action.'|'.$type.'|'.$id.'|'.$actor?->id);
            if (AuditEvent::where('event_key', $eventKey)->exists()) { return; }
            $event = new AuditEvent;
            $event->forceFill(['id' => (string) Str::ulid(), 'occurred_at' => now(), 'actor_user_id' => $actor?->id,
                'actor_type' => ! $actor ? 'anonymous' : ($actor->patient()->exists() ? 'patient' : 'staff'),
                'practice_id' => $practice, 'patient_id' => $patient, 'action' => $action,
                'resource_type' => $type, 'resource_public_id' => $id, 'request_id' => $requestId,
                'ip_hash' => $request?->ip() ? $this->fingerprint('ip:'.$request->ip()) : null,
                'user_agent_summary' => $browser, 'metadata' => $metadata ?: null, 'event_key' => $eventKey])->save();
        } catch (\Throwable) {
            // Discard SQL/exception contents; do not copy a failed event into ordinary logs.
            \App\Services\Security\SafeLog::error('Security audit storage unavailable', ['request_id' => $requestId]);
            if ($required) { throw new AuditStorageException; }
        }
    }
}
