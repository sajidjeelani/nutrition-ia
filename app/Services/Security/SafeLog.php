<?php
namespace App\Services\Security;
/** Normal application logs deliberately contain no caller-provided text/context. */
final class SafeLog
{
    public static function __callStatic(string $level, array $arguments): void
    {
        $context = $arguments[1] ?? [];
        $safe = ['request_id' => request()->attributes->get('security_request_id')];
        if (isset($context['status']) && is_int($context['status']) && $context['status'] >= 100 && $context['status'] <= 599) $safe['status'] = $context['status'];
        if (in_array($context['stage'] ?? null, ['transcription', 'documentation', 'extraction'], true)) $safe['stage'] = $context['stage'];
        $messages = ['Security audit storage unavailable', 'Access audit unavailable', 'Application exception', 'Voice comparison stage stopped', 'Consultation scribe stopped', 'Clinical document request stopped', 'Patient explanation request stopped', 'Voice POC processing stopped', 'Voice POC unexpected failure', 'OpenRouter STT failed', 'Nutrition plan generation stopped', 'Practitioner voice analysis stopped', 'Practitioner voice analysis failed', 'Stored document generation stopped', 'Voice POC upstream failure', 'Stored explanation generation stopped', 'Stored plan generation stopped'];
        $message = in_array($arguments[0] ?? null, $messages, true) ? $arguments[0] : 'Application security event';
        $level = in_array($level, ['info','notice','warning','error'], true) ? $level : 'error';
        \Illuminate\Support\Facades\Log::{$level}($message, $safe);
    }
}
