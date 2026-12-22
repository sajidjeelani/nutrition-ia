<?php
namespace App\Http\Controllers\Access;
use App\Http\Controllers\Controller;
use App\Models\{AuditEvent, User};
use App\Services\Access\CurrentPractice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
final class SecurityActivityController extends Controller
{
    public function index(Request $r)
    {
        Gate::authorize('security');
        $practice = app(CurrentPractice::class)->resolve()->practice_id;
        $filters = $r->validate(['date'=>['nullable','date_format:Y-m-d'], 'actor'=>['nullable','integer','min:1'], 'action'=>['nullable',Rule::in(config('audit.actions'))]]);
        $query = AuditEvent::where('practice_id', $practice);
        if ($filters['date'] ?? null) $query->whereDate('occurred_at', $filters['date']);
        if ($filters['actor'] ?? null) $query->where('actor_user_id', $filters['actor']);
        if ($filters['action'] ?? null) $query->where('action', $filters['action']);
        $events = $query->select(['id','occurred_at','actor_user_id','actor_type','action','resource_type'])->orderByDesc('occurred_at')->orderByDesc('id')->paginate(25)->withQueryString();
        // Actor labels are references only. Never expose global users or clinical names in the audit UI.
        $actors = AuditEvent::where('practice_id', $practice)->whereNotNull('actor_user_id')->distinct()->orderBy('actor_user_id')->pluck('actor_user_id');
        return view('access.security', compact('events','actors','filters'));
    }
}
