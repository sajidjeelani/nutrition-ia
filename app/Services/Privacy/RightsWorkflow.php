<?php

namespace App\Services\Privacy;

use App\Models\DataRightsEvent;
use App\Models\DataRightsRequest;
use App\Models\Patient;
use App\Services\Access\CurrentPractice;
use App\Services\Audit\AuditLogger;
use App\Services\Portal\CurrentPatient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RightsWorkflow
{
    public const TYPES = ['access', 'export', 'rectification', 'restriction', 'erasure_review', 'account_closure', 'objection_review', 'other_privacy'];

    public const REASONS = ['scope_confirmed', 'identity_not_verified', 'request_unclear', 'legal_review_required', 'retention_obligation_review', 'scope_partially_available', 'duplicate_request', 'other_review_required'];

    public const TRANSITIONS = [
        'submitted' => ['identity_verification_required', 'under_review', 'cancelled'],
        'identity_verification_required' => ['under_review', 'cancelled'],
        'under_review' => ['waiting_for_information', 'approved', 'partially_approved', 'rejected'],
        'waiting_for_information' => ['under_review'],
        'approved' => ['processing'], 'partially_approved' => ['processing'], 'processing' => ['completed'],
    ];

    public function staff(): void
    {
        abort_unless(in_array(app(CurrentPractice::class)->resolve()->role, ['owner', 'admin'], true), 403);
    }

    public function scoped(string $publicId): DataRightsRequest
    {
        $this->staff();

        return DataRightsRequest::where('practice_id', app(CurrentPractice::class)->resolve()->practice_id)->where('public_id', $publicId)->firstOrFail();
    }

    public function submit(Patient $patient, string $type, ?string $explanation): DataRightsRequest
    {
        abort_unless(in_array($type, self::TYPES, true) && $patient->user_id === auth()->id() && $patient->portal_status === 'active', 403);

        return DB::transaction(function () use ($patient, $type, $explanation) {
            $current = app(CurrentPatient::class)->resolve(true);
            abort_unless($current->id === $patient->id && $current->practice_id === $patient->practice_id, 403);
            $patient = $current;
            $row = DataRightsRequest::create(['practice_id' => $patient->practice_id, 'patient_id' => $patient->id, 'requesting_user_id' => auth()->id(), 'type' => $type, 'status' => 'submitted', 'requested_at' => now(), 'explanation' => $explanation]);
            $this->event($row, 'request_submitted', null);

            return $row;
        });
    }

    public function transition(DataRightsRequest $row, string $status): void
    {
        abort_unless(in_array($status, self::TRANSITIONS[$row->status] ?? [], true), 409, __('privacy.invalid_transition'));
        $row->status = $status;
    }

    public function event(DataRightsRequest $row, string $action, ?string $from, ?string $reason = null): void
    {
        DataRightsEvent::create(['data_rights_request_id' => $row->id, 'practice_id' => $row->practice_id, 'patient_id' => $row->patient_id, 'actor_user_id' => auth()->id(), 'action' => $action, 'from_status' => $from, 'to_status' => $row->status, 'reason_code' => $reason, 'created_at' => now()]);
        app(AuditLogger::class)->record('privacy.'.$action, $row);
    }

    public function act(DataRightsRequest $request, array $data, bool $patient = false): DataRightsRequest
    {
        return DB::transaction(function () use ($request, $data, $patient) {
            $row = DataRightsRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            abort_unless($row->version === (int) $data['version'], 409, __('privacy.stale'));
            if ($patient) {
                app(CurrentPatient::class)->resolve(true);
                abort_unless($row->requesting_user_id === auth()->id() && $row->patient->user_id === auth()->id(), 404);
            } else {
                $this->staff();
                abort_unless($row->practice_id === app(CurrentPractice::class)->resolve()->practice_id, 404);
            }
            $from = $row->status;
            $action = $data['action'];
            if ($action === 'cancel') {
                abort_unless($patient && in_array($from, ['submitted', 'identity_verification_required'], true), 409);
                $this->transition($row, 'cancelled');
                $row->closed_at = now();
                $event = 'request_cancelled';
            } else {
                abort_if($patient || in_array($from, ['completed', 'cancelled', 'rejected'], true), 409);
                $event = 'request_updated';
                if ($action === 'assign') {
                    $member = $row->patient->practice->memberships()->where('status', 'active')->whereIn('role', ['owner', 'admin'])->where('user_id', $data['assigned_to_user_id'])->whereHas('user', fn ($q) => $q->where('status', 'active'))->firstOrFail();
                    $row->assigned_to_user_id = $member->user_id;
                    $event = 'request_assigned';
                } elseif ($action === 'review') {
                    $this->transition($row, 'under_review');
                } elseif ($action === 'verify') {
                    abort_unless(! $row->identity_verified_at && in_array($from, ['submitted', 'identity_verification_required', 'waiting_for_information', 'under_review'], true), 409);
                    if ($from !== 'under_review') {
                        $this->transition($row, 'under_review');
                    } $row->identity_verified_at = now();
                    $row->verified_by_user_id = auth()->id();
                    $event = 'identity_verified';
                } elseif ($action === 'identity_required') {
                    $this->transition($row, 'identity_verification_required');
                } elseif ($action === 'wait') {
                    $this->transition($row, 'waiting_for_information');
                } elseif ($action === 'decide') {
                    abort_unless(($row->identity_verified_at || $data['decision'] === 'rejected') && in_array($data['decision'], ['approved', 'partially_approved', 'rejected'], true) && in_array($data['reason_code'], self::REASONS, true), 409);
                    $this->transition($row, $data['decision']);
                    $row->decision = $data['decision'];
                    $row->decision_reason_code = $data['reason_code'];
                    $row->decision_notes = $data['decision_notes'] ?? null;
                    $row->reviewed_at = now();
                    $row->reviewed_by_user_id = auth()->id();
                    $event = 'decision_recorded';
                    if ($row->status === 'rejected') {
                        $row->closed_at = now();
                    }
                } elseif ($action === 'process') {
                    $this->transition($row, 'processing');
                } elseif (in_array($action, ['complete', 'close_account'], true)) {
                    abort_unless($row->identity_verified_at && $row->reviewed_at && in_array($row->decision, ['approved', 'partially_approved'], true), 409);
                    if ($action === 'close_account') {
                        abort_unless($row->type === 'account_closure' && ($data['confirmed'] ?? false), 409);
                        if (in_array($from, ['approved', 'partially_approved'], true)) {
                            $this->transition($row, 'processing');
                        }
                        $person = Patient::whereKey($row->patient_id)->where('practice_id', $row->practice_id)->lockForUpdate()->firstOrFail();
                        abort_if($person->portal_status === 'closed', 409);
                        $person->forceFill(['portal_status' => 'closed'])->save();
                        if ($person->user_id) {
                            $user = $person->user()->lockForUpdate()->firstOrFail();
                            $user->forceFill(['remember_token' => Str::random(60)])->save();
                            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
                            DB::table('trusted_devices')->where('user_id', $user->id)->delete();
                        }
                        $person->portalInvitations()->where('status', 'pending')->update(['status' => 'revoked']);
                        DB::table('privacy_exports')->where('patient_id', $person->id)->where('practice_id', $person->practice_id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
                        app(AuditLogger::class)->record('privacy.account_closed', $row);
                    } else {
                        abort_if(in_array($row->type, ['account_closure', 'erasure_review'], true), 409, __('privacy.no_erasure'));
                    }
                    $this->transition($row, 'completed');
                    $row->completion_reference = $data['completion_reference'];
                    $row->completed_at = now();
                    $row->closed_at = now();
                    $event = 'request_completed';
                } else {
                    abort(422);
                }
            }
            $row->version++;
            $row->save();
            $this->event($row, $event, $from, $data['reason_code'] ?? null);

            return $row;
        });
    }
}
