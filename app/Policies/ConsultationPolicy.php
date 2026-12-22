<?php

namespace App\Policies;

use App\Models\Consultation;
use App\Services\Clinical\CurrentPractitioner;
use Illuminate\Contracts\Auth\Authenticatable;

final class ConsultationPolicy
{
    public function view(?Authenticatable $user, Consultation $record): bool
    {
        return $record->practice_id === app(CurrentPractitioner::class)->resolve()->practice_id;
    }

    public function create(?Authenticatable $user): bool
    {
        return app(CurrentPractitioner::class)->resolve()->status === 'active';
    }

    public function update(?Authenticatable $user, Consultation $record): bool
    {
        return $this->view($user, $record);
    }

    public function archive(?Authenticatable $user, Consultation $record): bool
    {
        return $this->view($user, $record);
    }
}
