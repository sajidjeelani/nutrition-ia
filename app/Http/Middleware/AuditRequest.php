<?php

namespace App\Http\Middleware;

use App\Models\{Patient, Consultation, NutritionPlan, ClinicalDocument, HealthLiteracyAnnotation};
use App\Services\Audit\{AuditLogger, AuditStorageException};
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB};

final class AuditRequest
{
    public function handle(Request $r, Closure $next)
    {
        $critical = ! $r->isMethodSafe() && $r->routeIs('clinical.*', 'portal.*', 'patient.*', 'auth.login', 'practice.*', 'team.*', 'account.*', 'identity.*')
            && ! $r->routeIs('*.generate', '*.analyze', '*.document', '*.transcribe', '*.meal', '*.logout', 'clinical.plans.composition');
        $r->attributes->set('critical_audit', $critical);
        if (! $critical) {
            $response = $next($r);
            if ($r->isMethod('GET') && $response->getStatusCode() === 200) { $this->access($r); }
            return $response;
        }
        $previousPractice = $r->session()->get('current_practice_id');
        DB::beginTransaction();
        try {
            $response = $next($r);
            if ($response->getStatusCode() >= 400) {
                DB::rollBack();
                if ($r->routeIs('practice.select')) $r->session()->put('current_practice_id', $previousPractice);
                if ($r->routeIs('auth.login','patient.authenticate','patient.activate.store', 'identity.challenge.store')) {
                    Auth::logout();
                    if ($response->getStatusCode() === 422 || $r->session()->has('errors')) {
                        $logger = app(AuditLogger::class);
                        $logger->record('authentication.login_failed', metadata:['email_hash'=>$logger->fingerprint('email:'.strtolower(trim((string)$r->input('email'))))], required:false);
                    }
                }
            } else {
                DB::commit();
                if ($r->routeIs('auth.login','patient.authenticate') && !$r->user() && $r->session()->has('errors')) {
                    $logger = app(AuditLogger::class);
                    $logger->record('authentication.login_failed', metadata:['email_hash'=>$logger->fingerprint('email:'.strtolower(trim((string)$r->input('email'))))], required:false);
                }
            }
            return $response;
        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) DB::rollBack();
            if ($r->routeIs('practice.select')) $r->session()->put('current_practice_id', $previousPractice);
            if ($e instanceof \Illuminate\Validation\ValidationException && $r->routeIs('auth.login','patient.authenticate') && $r->filled('email')) {
                $logger = app(AuditLogger::class);
                $logger->record('authentication.login_failed', metadata: ['email_hash'=>$logger->fingerprint('email:'.strtolower(trim((string)$r->input('email'))))], required: false);
            }
            if (($e instanceof AuditStorageException && $r->routeIs('auth.login', 'patient.authenticate', 'patient.activate.store', 'identity.challenge.store')) || ($r->routeIs('identity.challenge.store') && Auth::check())) {
                Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken();
            }
            throw $e;
        }
    }

    private function access(Request $r): void
    {
        if (! $r->user()) { return; }
        [$action, $class, $parameter] = match (true) {
            $r->routeIs('clinical.patients.show') => ['patient.view', Patient::class, 'patient'],
            $r->routeIs('clinical.consultations.show', 'clinical.consultations.workspace') => ['consultation.view', Consultation::class, 'consultation'],
            $r->routeIs('clinical.plans.show', 'patient.plans.show') => ['nutrition_plan.view', NutritionPlan::class, 'plan'],
            $r->routeIs('clinical.documents.show', 'clinical.documents.patient', 'patient.documents.show') => ['clinical_document.view', ClinicalDocument::class, 'document'],
            $r->routeIs('clinical.engagement.show', 'patient.checkins') => ['checkin.view', NutritionPlan::class, 'plan'],
            $r->routeIs('clinical.literacy.show') => ['health_literacy.view', $r->route('sourceType') === 'nutrition_plan' ? NutritionPlan::class : ClinicalDocument::class, 'source'],
            default => [null, null, null],
        };
        if (! $action) { return; }
        try {
            $id = $r->route($parameter);
            $record = $id instanceof \Illuminate\Database\Eloquent\Model ? $id : $class::where('public_id', $id)->first();
            if (! $record) { return; }
            // Access was authorized by the controller; re-check the audit scope rather than trusting a URL ID.
            $patient = $r->user()->patient()->first();
            $allowed = $patient ? $record->patient_id === $patient->id && $record->practice_id === $patient->practice_id
                : $r->user()->memberships()->where('practice_id', $record->practice_id)->where('status', 'active')->exists();
            if ($allowed) { app(AuditLogger::class)->record($action, $record, required: false); }
        } catch (\Throwable) {
            \App\Services\Security\SafeLog::warning('Access audit unavailable', ['request_id' => $r->attributes->get('security_request_id')]);
        }
    }
}
