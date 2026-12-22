<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Proxy trust comes from config/edge.php (fail closed); never a blanket trustProxies(at: '*').
        $middleware->replace(\Illuminate\Http\Middleware\TrustProxies::class, \App\Http\Middleware\TrustEdgeProxies::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->web(append: [\App\Http\Middleware\CanonicalAccountHost::class, \App\Http\Middleware\DevelopmentSurface::class, \App\Http\Middleware\StaffSecurity::class, \App\Http\Middleware\TemporaryAudioCleanup::class, \App\Http\Middleware\AuditRequest::class]);
        $middleware->redirectGuestsTo(fn (Request $r) => route($r->routeIs('patient.*') ? 'patient.login' : 'marketing.login', ['locale' => $r->route('locale') ?? config('localization.default')]));
        $middleware->redirectUsersTo(fn (Request $r) => route($r->user()?->patient()->exists() ? 'patient.home' : 'access.home', ['locale' => $r->route('locale') ?? config('localization.default')]));
        // Preserve the explicitly submitted clinical text, including intentional whitespace.
        $middleware->trimStrings(except: [fn (Request $request) => $request->is('*/nutritionist/consultations/*/save', '*/nutritionist/consultations/*/documents/save', '*/nutritionist/materials/*/*/explanations')]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['current_password','code','recovery_code','token','explanation','decision_notes','completion_reference']);
        // Validation errors may be flashed, clinical submissions must never enter a session.
        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, Request $r) {
            if (! $r->expectsJson() && $r->routeIs('clinical.*', 'patient.*', 'portal.*') && ! $r->routeIs('patient.login*', 'patient.password.*', 'patient.invitation.*')) {
                return redirect()->to($e->redirectTo ?? url()->previous())->withErrors($e->errors(), $e->errorBag);
            }
        });
        $exceptions->render(function (\App\Services\Audit\AuditStorageException $e, Request $r) {
            return $r->expectsJson() ? response()->json(['message' => __('security.audit_unavailable')], 503) : response(__('security.audit_unavailable'), 503);
        });
        // Never serialize exception messages, SQL bindings, request bodies or traces into normal logs.
        $exceptions->report(function (\Throwable $e) {
            \App\Services\Security\SafeLog::error('Application exception', ['request_id' => request()->attributes->get('security_request_id'), 'category' => class_basename($e)]);
            return false;
        });
    })->create();
