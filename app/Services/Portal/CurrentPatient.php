<?php

namespace App\Services\Portal;

use App\Models\Patient;
use Illuminate\Support\Facades\Auth;

final class CurrentPatient
{
    public function resolve(bool $lock = false): Patient
    {
        $user = Auth::user();
        abort_unless($user && $user->status === 'active' && ! $user->memberships()->exists(), 403);
        $query = Patient::where('user_id', $user->id)->where('portal_status', 'active')->whereNull('archived_at')
            ->whereHas('practice', fn ($q) => $q->where('status', 'active'));
        if ($lock) { $query->lockForUpdate(); }

        return $query->firstOr(fn () => abort(403, __('portal.unavailable')));
    }
}
