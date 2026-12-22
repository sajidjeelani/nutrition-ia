<?php

namespace App\Http\Controllers\Clinical;

use App\Http\Controllers\Controller;
use App\Http\Requests\PatientRequest;
use App\Models\Patient;
use App\Services\Clinical\CurrentPractitioner;
use App\Services\Clinical\PatientDeletion;
use App\Services\Consultations\PreVisitBriefService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class PatientController extends Controller
{
    public function __construct(private CurrentPractitioner $context) {}

    public function index(Request $r)
    {
        $filters = $r->validate(['search' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'in:active,followup,archived,all'], 'sort' => ['nullable', 'in:name_asc,name_desc,newest']]);
        $q = $this->context->patients();
        $status = $filters['status'] ?? 'all';
        if ($status !== 'all') {
            $q->where('status', $status);
        }
        if ($search = trim($filters['search'] ?? '')) {
            $term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
            $q->where(fn ($q) => $q->whereRaw("first_name LIKE ? ESCAPE '!'", [$term])->orWhereRaw("last_name LIKE ? ESCAPE '!'", [$term])->orWhereRaw("email LIKE ? ESCAPE '!'", [$term]));
        }
        $sort = $filters['sort'] ?? 'name_asc';
        if ($sort === 'newest') {
            $q->orderByDesc('created_at');
        } else {
            $q->orderBy('last_name', $sort === 'name_desc' ? 'desc' : 'asc')->orderBy('first_name');
        }

        return view('clinical.patients.index', ['patients' => $q->orderBy('id')->paginate(10)->withQueryString(), 'filters' => $filters]);
    }

    public function create()
    {
        Gate::authorize('create', Patient::class);

        return view('clinical.patients.form', ['patient' => new Patient(['preferred_language' => app()->getLocale(), 'status' => 'active'])]);
    }

    public function store(PatientRequest $r)
    {
        Gate::authorize('create', Patient::class);
        $patient = $this->context->resolve()->practice->patients()->create($r->validated());

        return redirect()->route('clinical.patients.show', ['locale' => app()->getLocale(), 'patient' => $patient])->with('clinical_status', __('clinical.patient_saved'));
    }

    public function show(string $locale, string $patient)
    {
        $patient = $this->context->patient($patient);
        Gate::authorize('view', $patient);

        return view('clinical.patients.show', ['patient' => $patient, 'consultations' => $patient->consultations()->where('practice_id', $this->context->resolve()->practice_id)->with('practitioner')->latest('started_at')->paginate(10), 'history' => app(PreVisitBriefService::class)->forStoredPatient($patient)]);
    }

    public function edit(string $locale, string $patient)
    {
        $patient = $this->context->patient($patient);
        Gate::authorize('update', $patient);

        return view('clinical.patients.form', compact('patient'));
    }

    public function update(PatientRequest $r, string $locale, string $patient)
    {
        $patient = $this->context->patient($patient);
        Gate::authorize('update', $patient);
        abort_if($patient->archived_at, 409);
        $patient->update($r->validated());

        return redirect()->route('clinical.patients.show', ['locale' => $locale, 'patient' => $patient])->with('clinical_status', __('clinical.patient_saved'));
    }

    public function archive(string $locale, string $patient)
    {
        $patient = $this->context->patient($patient);
        Gate::authorize('archive', $patient);
        $patient->status = 'archived';
        $patient->archived_at ??= now();
        $patient->save();

        return redirect()->route('clinical.patients.index',['locale' => $locale])->with('clinical_status',__('clinical.patient_archived'));
    }

    public function destroy(Request $request, string $locale, string $patient, PatientDeletion $deletion)
    {
        $patient = $this->context->patient($patient);
        Gate::authorize('delete', $patient);
        $request->validate(['confirm_delete' => ['accepted']], ['confirm_delete.accepted' => __('patient_deletion.confirm')]);
        $deletion->delete($patient);

        return redirect()->route('clinical.patients.index', ['locale' => $locale])->with('clinical_status', __('patient_deletion.deleted'));
    }
}
