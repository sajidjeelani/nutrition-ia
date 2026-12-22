<?php

namespace App\Http\Controllers\Privacy;

use App\Http\Controllers\Controller;
use App\Models\DataRightsRequest;
use App\Services\Access\AccountIdentity;
use App\Services\Access\CurrentPractice;
use App\Services\Audit\AuditLogger;
use App\Services\Portal\CurrentPatient;
use App\Services\Privacy\ExportRegistry;
use App\Services\Privacy\PrivateExports;
use App\Services\Privacy\RightsWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class PrivacyController extends Controller
{
    private function staff(Request $r): bool
    {
        return $r->routeIs('practice.privacy.*');
    }

    private function row(Request $r, string $id): DataRightsRequest
    {
        if ($this->staff($r)) {
            return app(RightsWorkflow::class)->scoped($id);
        }
        $patient = app(CurrentPatient::class)->resolve();

        return DataRightsRequest::where('practice_id', $patient->practice_id)->where('patient_id', $patient->id)->where('public_id', $id)->firstOrFail();
    }

    private function detail(Request $r, DataRightsRequest $row)
    {
        return redirect()->route($this->staff($r) ? 'practice.privacy.show' : 'patient.privacy.show', ['locale' => app()->getLocale(), 'rights' => $row->public_id]);
    }

    public function index(Request $r)
    {
        $staff = $this->staff($r);
        if ($staff) {
            app(RightsWorkflow::class)->staff();
            $query = DataRightsRequest::where('practice_id', app(CurrentPractice::class)->resolve()->practice_id);
        } else {
            $patient = app(CurrentPatient::class)->resolve();
            $query = DataRightsRequest::where('practice_id', $patient->practice_id)->where('patient_id', $patient->id);
        }
        $filters = $r->validate(['type' => ['nullable', Rule::in(RightsWorkflow::TYPES)], 'status' => ['nullable', Rule::in(array_unique(array_merge(array_keys(RightsWorkflow::TRANSITIONS), ['completed', 'cancelled', 'rejected'])))]]);
        foreach ($filters as $key => $value) {
            if ($value) {
                $query->where($key, $value);
            }
        }

        return view('privacy.index', ['staff' => $staff, 'requests' => $query->with(['patient:id,first_name,last_name', 'assignedTo:id,name'])->latest('requested_at')->paginate(10)->withQueryString(), 'filters' => $filters]);
    }

    public function submit(Request $r)
    {
        $data = $r->validate(['type' => ['required', Rule::in(RightsWorkflow::TYPES)], 'explanation' => ['nullable', 'string', 'max:500'], 'confirmed' => ['accepted'], 'patient_id' => ['prohibited'], 'practice_id' => ['prohibited']]);
        $row = app(RightsWorkflow::class)->submit(app(CurrentPatient::class)->resolve(), $data['type'], $data['explanation'] ?? null);

        return $this->detail($r, $row)->with('portal_status', __('privacy.submitted_notice'));
    }

    public function show(Request $r, string $locale, string $rights)
    {
        $row = $this->row($r, $rights);
        $staff = $this->staff($r);
        app(AuditLogger::class)->record('privacy.request_viewed', $row);
        $members = $staff ? $row->patient->practice->memberships()->where('status', 'active')->whereIn('role', ['owner', 'admin'])->whereHas('user', fn ($q) => $q->where('status', 'active'))->with('user:id,name')->get() : collect();
        $exports = $row->exports()->whereNull('revoked_at')->whereNull('pruned_at')->where('expires_at', '>', now())->get();
        $links = $exports->mapWithKeys(fn ($e) => [$e->public_id => URL::temporarySignedRoute($staff ? 'practice.privacy.download' : 'patient.privacy.download', now()->addMinutes(config('privacy.link_minutes')), ['locale' => $locale, 'rights' => $row->public_id, 'export' => $e->public_id, 'viewer' => $r->user()->public_id])]);

        return view('privacy.show', compact('row', 'staff', 'members', 'exports', 'links'));
    }

    public function act(Request $r, string $locale, string $rights)
    {
        $row = $this->row($r, $rights);
        $staff = $this->staff($r);
        $data = $r->validate(['version' => 'required|integer|min:1', 'action' => ['required', Rule::in($staff ? ['assign', 'review', 'verify', 'identity_required', 'wait', 'decide', 'process', 'complete', 'close_account'] : ['cancel'])],
            'assigned_to_user_id' => 'required_if:action,assign|nullable|integer', 'decision' => ['required_if:action,decide', 'nullable', Rule::in(['approved', 'partially_approved', 'rejected'])],
            'reason_code' => ['required_if:action,decide', 'nullable', Rule::in(RightsWorkflow::REASONS)], 'decision_notes' => 'nullable|string|max:500',
            'completion_reference' => ['required_if:action,complete,close_account', 'nullable', 'string', 'max:120', 'regex:/\A[a-zA-Z0-9 .:_\/-]+\z/D'], 'confirmed' => 'exclude_unless:action,close_account|required|accepted']);
        if ($data['action'] === 'close_account' && ! $this->fresh($r)) {
            return $this->confirmRedirect($r, $row);
        }
        app(RightsWorkflow::class)->act($row, $data, ! $staff);

        return $this->detail($r, $row)->with($staff ? 'access_status' : 'portal_status', __('privacy.saved'));
    }

    private function fresh(Request $r): bool
    {
        $proof = $r->session()->get('privacy.confirmation');
        $identity = app(AccountIdentity::class);

        return is_array($proof) && ($proof['at'] ?? 0) > now()->timestamp - config('privacy.confirmation_seconds') && hash_equals($identity->stamp($r->user()), (string) ($proof['stamp'] ?? ''))
            && (! $this->staff($r) || ! $identity->confirmed($r->user()) || hash_equals($identity->stamp($r->user()), (string) $r->session()->get('security.mfa_stamp', '')));
    }

    private function confirmRedirect(Request $r, DataRightsRequest $row)
    {
        $r->session()->put('privacy.return', ['id' => $row->public_id, 'staff' => $this->staff($r)]);

        return redirect()->route($this->staff($r) ? 'practice.privacy.confirm' : 'patient.privacy.confirm', ['locale' => app()->getLocale()]);
    }

    public function confirmation(Request $r)
    {
        if ($this->staff($r)) {
            app(RightsWorkflow::class)->staff();
        }

        return view('privacy.confirm', ['staff' => $this->staff($r)]);
    }

    public function confirm(Request $r)
    {
        if ($this->staff($r)) {
            app(RightsWorkflow::class)->staff();
        }
        $r->validate(['current_password' => 'required|string|max:256']);
        if (! Hash::check($r->input('current_password'), $r->user()->password)) {
            throw ValidationException::withMessages(['current_password' => __('identity.invalid')]);
        }
        $r->session()->put('privacy.confirmation', ['at' => now()->timestamp, 'stamp' => app(AccountIdentity::class)->stamp($r->user())]);
        $return = $r->session()->pull('privacy.return');
        if (is_array($return) && $return['staff'] === $this->staff($r)) {
            return $this->detail($r, $this->row($r, $return['id']));
        }

        return redirect()->route($this->staff($r) ? 'practice.privacy.index' : 'patient.privacy.index', ['locale' => app()->getLocale()]);
    }

    public function generate(Request $r, string $locale, string $rights)
    {
        $row = $this->row($r, $rights);
        app(RightsWorkflow::class)->staff();
        if (! $this->fresh($r)) {
            return $this->confirmRedirect($r, $row);
        }
        $data = $r->validate(['categories' => 'required|array|min:1|max:8', 'categories.*' => ['required', 'distinct', Rule::in(ExportRegistry::ALLOWED)]]);
        app(PrivateExports::class)->generate($row, $data['categories']);

        return $this->detail($r, $row)->with('access_status', __('privacy.export_ready'));
    }

    public function download(Request $r, string $locale, string $rights, string $export)
    {
        abort_unless($r->hasValidSignature() && hash_equals((string) $r->user()->public_id, (string) $r->query('viewer')), 403);
        $row = $this->row($r, $rights);
        $artifact = $row->exports()->where('public_id', $export)->firstOrFail();
        if (! $this->fresh($r)) {
            return $this->confirmRedirect($r, $row);
        }
        $text = app(PrivateExports::class)->download($row, $artifact);

        return response()->streamDownload(fn () => print ($text), 'seve-data-'.$artifact->public_id.'.json', ['Content-Type' => 'application/json; charset=UTF-8', 'Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer']);
    }

    public function support()
    {
        app(RightsWorkflow::class)->staff();
        $practice = app(CurrentPractice::class)->resolve()->practice;
        app(AuditLogger::class)->record('privacy.support_viewed', $practice);
        $patients = $practice->patients()->with('user:id,status,email_verified_at,last_login_at,two_factor_confirmed_at')->orderBy('last_name')->paginate(15);
        $entries = $patients->getCollection()->map(fn ($p) => ['name' => $p->full_name, 'portal_status' => $p->portal_status, 'account_status' => $p->user?->status, 'verified' => (bool) $p->user?->email_verified_at, 'mfa' => (bool) $p->user?->two_factor_confirmed_at, 'last_login' => $p->user?->last_login_at, 'invitation' => $p->portalInvitations()->latest('id')->value('status'), 'requests' => DataRightsRequest::where('practice_id', $practice->id)->where('patient_id', $p->id)->count()]);

        return view('privacy.support', ['staff' => true, 'entries' => $entries, 'pagination' => $patients]);
    }
}
