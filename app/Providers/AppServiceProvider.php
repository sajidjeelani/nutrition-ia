<?php

namespace App\Providers;

use App\Models\ClinicalDocument;
use App\Models\Consultation;
use App\Models\HealthLiteracyAnnotation;
use App\Models\Patient;
use App\Models\User;
use App\Policies\ClinicalDocumentPolicy;
use App\Policies\ConsultationPolicy;
use App\Policies\HealthLiteracyAnnotationPolicy;
use App\Policies\PatientPolicy;
use App\Services\Access\PracticePermissions;
use App\Services\AI\OpenAiDocumentDraftGenerator;
use App\Services\Documents\DocumentDraftGenerator;
use App\Services\Nutrition\NutritionCompositionServiceInterface;
use App\Services\Nutrition\UncalculatedNutritionCompositionService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        \Laravel\Fortify\Fortify::ignoreRoutes();
        $this->app->bind(\App\Services\Portal\PatientInvitationSender::class, config('security.invitation_sender') === 'development' ? \App\Services\Portal\DevelopmentPatientInvitationSender::class : \App\Services\Portal\DisabledPatientInvitationSender::class);
        $this->app->bind(DocumentDraftGenerator::class, OpenAiDocumentDraftGenerator::class);
        $this->app->bind(NutritionCompositionServiceInterface::class, UncalculatedNutritionCompositionService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\RateLimiter::for('privacy-submissions', fn (\Illuminate\Http\Request $r) => \Illuminate\Cache\RateLimiting\Limit::perHour(config('privacy.requests_per_hour'))->by('privacy-submit:'.$r->user()?->id));
        \Illuminate\Support\Facades\RateLimiter::for('privacy-exports', fn (\Illuminate\Http\Request $r) => \Illuminate\Cache\RateLimiting\Limit::perHour(config('privacy.exports_per_hour'))->by('privacy-export:'.$r->user()?->id));
        // Bounds outbound invitation email per inviting user and per practice.
        \Illuminate\Support\Facades\RateLimiter::for('team-invitations', fn (\Illuminate\Http\Request $r) => [
            \Illuminate\Cache\RateLimiting\Limit::perMinute(config('team.invitations_per_minute'))->by('team-invite-user:'.$r->user()?->id),
            \Illuminate\Cache\RateLimiting\Limit::perHour(config('team.invitations_per_hour_per_practice'))->by('team-invite-practice:'.$r->session()->get('current_practice_id')),
        ]);
        \Illuminate\Support\Facades\RateLimiter::for('account-factor', fn (\Illuminate\Http\Request $r) =>
            \Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by('factor:'.($r->user()?->id ?? $r->session()->get('security.pending.id') ?? $r->ip())));
        Gate::policy(Patient::class, PatientPolicy::class);
        Gate::policy(Consultation::class, ConsultationPolicy::class);
        Gate::policy(ClinicalDocument::class, ClinicalDocumentPolicy::class);
        Gate::policy(HealthLiteracyAnnotation::class, HealthLiteracyAnnotationPolicy::class);
        foreach (['clinical', 'team', 'practice', 'ownership', 'security'] as $ability) {
            Gate::define($ability, fn (User $user) => app(PracticePermissions::class)->allows($ability));
        }
        foreach ([Patient::class, Consultation::class, ClinicalDocument::class, HealthLiteracyAnnotation::class, User::class,
            \App\Models\NutritionPlan::class, \App\Models\PatientPortalInvitation::class, \App\Models\ConsultationConsent::class,
            \App\Models\Practice::class, \App\Models\PracticeMembership::class, \App\Models\MealCheckIn::class, \App\Models\GoalCheckIn::class, \App\Models\DailyCheckIn::class] as $model) {
            $model::observe(\App\Services\Audit\ClinicalAuditObserver::class);
        }
        Paginator::useBootstrapFive();
        //
    }
}
