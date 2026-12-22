<?php

namespace App\Policies;

use App\Models\HealthLiteracyAnnotation;
use App\Services\Clinical\CurrentPractitioner;
use Illuminate\Contracts\Auth\Authenticatable;

final class HealthLiteracyAnnotationPolicy
{
    public function view(?Authenticatable $user, HealthLiteracyAnnotation $record): bool
    {
        return $record->practice_id === app(CurrentPractitioner::class)->resolve()->practice_id;
    }

    public function create(?Authenticatable $user): bool
    {
        return app(CurrentPractitioner::class)->resolve()->status === 'active';
    }

    public function update(?Authenticatable $user, HealthLiteracyAnnotation $record): bool
    {
        return $this->view($user, $record);
    }

    public function approve(?Authenticatable $user, HealthLiteracyAnnotation $record): bool
    {
        return $this->update($user, $record);
    }

    public function remove(?Authenticatable $user, HealthLiteracyAnnotation $record): bool
    {
        return $this->update($user, $record);
    }
}
