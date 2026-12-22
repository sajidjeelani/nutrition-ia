<?php

namespace App\Services\Clinical;

use App\Models\Patient;
use App\Models\PrivacyExport;
use App\Services\Audit\AuditLogger;
use App\Services\Privacy\PrivateExports;
use App\Services\Security\SafeLog;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class PatientDeletion
{
    public function __construct(private AuditLogger $audit) {}

    public function delete(Patient $patient): void
    {
        $exportPaths = [];
        try {
            DB::transaction(function () use ($patient, &$exportPaths) {
                $patient = Patient::whereKey($patient->id)->where('practice_id', $patient->practice_id)
                    ->lockForUpdate()->firstOrFail();
                Gate::authorize('delete', $patient);
                $scope = ['practice_id' => $patient->practice_id, 'patient_id' => $patient->id];
                $user = $patient->user()->lockForUpdate()->first();
                $deletePortalUser = $user && ! $user->memberships()->exists() && ! $user->practitioners()->exists();
                $exportPaths = PrivacyExport::where($scope)->get()
                    ->map(fn (PrivacyExport $export) => app(PrivateExports::class)->path($export))->all();

                // Required evidence survives. Only live foreign-key pointers to deleted rows are detached.
                $this->audit->record('patient.deleted', $patient);
                DB::table('audit_events')->where($scope)->update(['patient_id' => null]);

                // Local-only fictional-data deletion also removes privacy cases and their dependent evidence.
                DB::table('privacy_exports')->where($scope)->delete();
                DB::table('data_rights_events')->where($scope)->delete();
                DB::table('data_rights_requests')->where($scope)->delete();

                DB::table('nutrition_plan_snapshot_foods')->whereIn(
                    'snapshot_id', DB::table('nutrition_plan_snapshots')->where($scope)->select('id')
                )->delete();
                foreach ([
                    'health_literacy_annotations', 'clinical_document_sections', 'clinical_documents',
                    'meal_check_ins', 'goal_check_ins', 'daily_check_ins', 'nutrition_plan_snapshots',
                    'nutrition_plan_ingredients', 'nutrition_goals', 'nutrition_plan_meals',
                    'nutrition_plan_days', 'nutrition_plans', 'consultation_consents',
                    'patient_portal_invitations',
                ] as $table) {
                    DB::table($table)->where($scope)->delete();
                }
                foreach (['consultation_transcripts', 'consultation_documentations'] as $table) {
                    DB::table($table)->whereIn('consultation_id', $patient->consultations()->where($scope)->select('id'))->delete();
                }
                $patient->consultations()->where($scope)->delete();
                $patient->delete();

                if ($deletePortalUser) {
                    DB::table(config('auth.passwords.users.table'))->where('email', $user->email)->delete();
                    DB::table('audit_events')->where('actor_user_id', $user->id)->update(['actor_user_id' => null]);
                    // Existing sessions can no longer resolve this user. Trusted devices cascade.
                    $user->delete();
                }
            });
        } catch (QueryException $error) {
            if (in_array((string) $error->getCode(), ['23000', '23503'], true)) {
                $this->protectedRecord();
            }

            throw $error;
        }

        // Export files are encrypted and become inaccessible once their DB rows are removed.
        // If cleanup fails, the existing manual orphan-pruning command can remove it later.
        foreach ($exportPaths as $path) {
            try {
                if (! Storage::disk('privacy')->delete($path)) {
                    throw new \RuntimeException('Privacy export cleanup failed');
                }
            } catch (\Throwable) {
                SafeLog::error('Patient deletion export cleanup unavailable');
            }
        }
    }

    private function protectedRecord(): never
    {
        throw ValidationException::withMessages(['patient' => __('patient_deletion.protected')]);
    }
}
