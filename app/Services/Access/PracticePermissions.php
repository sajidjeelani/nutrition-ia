<?php

namespace App\Services\Access;

final class PracticePermissions
{
    public function allows(string $ability): bool
    {
        $m = app(CurrentPractice::class)->selected();
        if (! $m || ! in_array($ability, config('permissions.'.$m->role, []), true)) {
            return false;
        }
        if ($ability === 'clinical') {
            return $m->user->practitioners()->where('practice_id', $m->practice_id)->where('status', 'active')->exists();
        }

return true;
    }
}
