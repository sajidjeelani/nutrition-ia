<?php

namespace App\Policies;

use App\Models\Patient;
use App\Services\Access\PracticePermissions;
use App\Services\Clinical\CurrentPractitioner;
use Illuminate\Contracts\Auth\Authenticatable;

final class PatientPolicy
{
    public function managePortal(?Authenticatable $user, Patient $record): bool
    {
        if (! $user || $user->patient()->exists()) { return false; }
        $membership = app(\App\Services\Access\CurrentPractice::class)->selected();
        return $membership && $record->practice_id === $membership->practice_id
            && in_array($membership->role, config('patient-portal.staff_roles'), true)
            && ($membership->role !== 'practitioner' || app(\App\Services\Access\PracticePermissions::class)->allows('clinical'));
    }

    public function view(?Authenticatable $user, Patient $record): bool
    {
        return $record->practice_id === app(CurrentPractitioner::class)->resolve()->practice_id;
    }

    public function create(?Authenticatable $user): bool
    {
        return app(CurrentPractitioner::class)->resolve()->status === 'active';
    }

    public function update(?Authenticatable $user, Patient $record): bool
    {
        return $this->view($user, $record);
    }

    public function archive(?Authenticatable $user, Patient $record): bool
    {
        return $this->view($user, $record);
    }

    public function deleteAny(?Authenticatable $user): bool
    {
        return $user !== null && app()->environment(['local', 'testing'])
            && app(PracticePermissions::class)->allows('practice')
            && app(PracticePermissions::class)->allows('clinical');
    }

    public function delete(?Authenticatable $user, Patient $record): bool
    {
        return $this->deleteAny($user) && $this->view($user, $record);
    }
}
