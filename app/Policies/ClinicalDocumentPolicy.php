<?php

namespace App\Policies;

use App\Models\ClinicalDocument;
use App\Services\Clinical\CurrentPractitioner;
use Illuminate\Contracts\Auth\Authenticatable;

final class ClinicalDocumentPolicy
{
    public function view(?Authenticatable $user, ClinicalDocument $record): bool
    {
        return $record->practice_id === app(CurrentPractitioner::class)->resolve()->practice_id && $record->practitioner_id === app(CurrentPractitioner::class)->resolve()->id;
    }

    public function create(?Authenticatable $user): bool
    {
        return app(CurrentPractitioner::class)->resolve()->status === 'active';
    }

    public function update(?Authenticatable $user, ClinicalDocument $record): bool
    {
        return $this->view($user, $record) && ! in_array($record->status, ['approved', 'archived'], true);
    }

    public function approve(?Authenticatable $user, ClinicalDocument $record): bool
    {
        return $this->update($user, $record);
    }

    public function remove(?Authenticatable $user, ClinicalDocument $record): bool
    {
        return $this->update($user, $record);
    }
}
