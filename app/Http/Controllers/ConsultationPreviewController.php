<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ConsultationPreviewController extends Controller
{
    public function index()
    {
        return view('pages.consultations.index', ['records' => config('consultation-preview.records')]);
    }

    public function create(Request $request, \App\Services\Consultations\PreVisitBriefService $service)
    {
        $selected = $request->query('patient', '');
        abort_unless(is_string($selected) && ($selected === '' || collect(config('patient-preview.patients'))->contains('id', $selected)), 404);
        $briefs = collect(config('patient-preview.patients'))->mapWithKeys(fn($patient)=>[$patient['id']=>$service->forPatient($patient['id'],app()->getLocale())])->all();
        return view('pages.consultations.create', ['selected' => $selected, 'briefs'=>$briefs, 'selectedPatient'=>collect(config('patient-preview.patients'))->firstWhere('id',$selected)]);
    }

    public function page(string $locale, string $fixture)
    {
        $consultation = collect(config('consultation-preview.records'))->firstWhere('id', $fixture);
        abort_unless($consultation, 404);
        $patient = collect(config('patient-preview.patients'))->firstWhere('id', $consultation['patient_id']);
        $page = request()->routeIs('preview.consultations.workspace') ? 'workspace'
            : (request()->routeIs('preview.consultations.review') ? 'review' : 'show');
        return view('pages.consultations.'.$page, compact('consultation', 'patient'));
    }
}
