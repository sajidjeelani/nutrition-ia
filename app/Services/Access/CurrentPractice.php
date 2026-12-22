<?php

namespace App\Services\Access;

use App\Models\PracticeMembership;
use Illuminate\Support\Facades\Auth;

final class CurrentPractice
{
    public function memberships()
    {
        $u = Auth::user();
        abort_unless($u && $u->status === 'active' && ! $u->patient()->exists(), 403);

        return $u->memberships()->where('status', 'active')->whereHas('practice', fn ($q) => $q->where('status', 'active'))->with('practice')->get();
    }

    public function selected(): ?PracticeMembership
    {
        $members = $this->memberships();
        $id = session('current_practice_id');
        if ($id !== null) {
            $m = $members->firstWhere('practice_id', (int) $id);
            if ($m) {
                return $m;
            }session()->forget('current_practice_id');
        }
        if ($members->count() === 1) {
            $m = $members->first();
            session(['current_practice_id' => $m->practice_id]);

            return $m;
        }

return null;
    }

    public function resolve(): PracticeMembership
    {
        $m = $this->selected();
        abort_unless($m, 403, __('access.no_practice'));

        return $m;
    }
}
