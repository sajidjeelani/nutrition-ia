<?php
namespace App\Http\Controllers\Clinical;
use App\Http\Controllers\Controller;
use App\Services\Clinical\{CurrentPractitioner, RecordingConsent};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
final class RecordingConsentController extends Controller
{
    public function change(Request $r, string $locale, string $consultation, RecordingConsent $consent)
    {
        $c = app(CurrentPractitioner::class)->consultation($consultation);
        $data = $r->validate(['action'=>['required', Rule::in(['obtain','withdraw'])], 'acknowledgement'=>$r->input('action') === 'obtain' ? ['required','accepted'] : ['prohibited']]);
        $consent->change($c, $data['action']);
        if ($r->expectsJson()) {
            return response()->json(['allowed' => $consent->allowed($c)], 200, ['Cache-Control' => 'no-store, private']);
        }

        return back()->with('security_status', __('security.consent_saved'));
    }
    public function check(string $locale, string $consultation, RecordingConsent $consent)
    {
        $c = app(CurrentPractitioner::class)->consultation($consultation);
        Gate::authorize('update', $c);
        return response()->json(['allowed'=>$consent->allowed($c)], $consent->allowed($c) ? 200 : 409);
    }
}
