<?php

namespace App\Services\Audit;

use App\Models\{Patient, Consultation, NutritionPlan, ClinicalDocument, HealthLiteracyAnnotation, PatientPortalInvitation, ConsultationConsent, User, PracticeMembership, Practice};
use Illuminate\Database\Eloquent\Model;

final class ClinicalAuditObserver
{
    public function saved(Model $row): void
    {
        // Only audited HTTP mutations. Seeders/migrations and tests that directly build fixtures are not user actions.
        if (! request()->attributes->get('critical_audit')) { return; }
        $new = $row->wasRecentlyCreated;
        $changes = array_diff(array_keys($row->getChanges()), ['updated_at', 'last_login_at', 'remember_token']);
        if (! $new && ! $changes) { return; }
        $action = match (true) {
            $row instanceof Patient => $this->patientAction($row, $new),
            $row instanceof Consultation => $new ? 'consultation.started' : ($row->wasChanged('status') && $row->status === 'completed' ? 'consultation.completed' : 'consultation.saved'),
            $row instanceof NutritionPlan => $row->wasChanged('status') && $row->status === 'approved' ? 'nutrition_plan.approved' : 'nutrition_plan.saved',
            $row instanceof ClinicalDocument => $row->wasChanged('status') && $row->status === 'approved' ? 'clinical_document.approved' : 'clinical_document.saved',
            $row instanceof HealthLiteracyAnnotation => 'health_literacy.saved',
            $row instanceof PatientPortalInvitation => $new ? 'patient_portal.invitation_created' : match ($row->status) { 'revoked' => 'patient_portal.invitation_revoked', 'expired' => 'patient_portal.invitation_expired', default => null },
            $row instanceof ConsultationConsent => $row->status === 'obtained' ? 'recording_consent.obtained' : 'recording_consent.withdrawn',
            $row instanceof User => $row->wasChanged('password') ? 'account.password_changed' : (! $new && in_array('name', $changes) || ! $new && in_array('locale', $changes) ? 'account.updated' : null),
            $row instanceof PracticeMembership => 'membership.changed',
            $row instanceof Practice => 'practice.updated',
            in_array(class_basename($row), ['MealCheckIn', 'GoalCheckIn', 'DailyCheckIn'], true) => $new ? 'checkin.created' : 'checkin.updated',
            default => null,
        };
        if ($action) {
            $actor = $action === 'patient_portal.activated' ? $row->user : null;
            app(AuditLogger::class)->record($action, $row, actor: $actor);
        }
    }

    public function deleted(Model $row): void
    {
        if ($row instanceof HealthLiteracyAnnotation && request()->attributes->get('critical_audit')) app(AuditLogger::class)->record('health_literacy.saved', $row);
    }

    private function patientAction(Patient $p, bool $new): ?string
    {
        if ($new) { return 'patient.created'; }
        if ($p->wasChanged('portal_status')) {
            return match ($p->portal_status) { 'suspended' => 'patient_portal.suspended', 'active' => $p->wasChanged('user_id') ? 'patient_portal.activated' : 'patient_portal.reactivated', default => null };
        }
        return $p->wasChanged('archived_at') && $p->archived_at ? 'patient.archived' : 'patient.updated';
    }
}
