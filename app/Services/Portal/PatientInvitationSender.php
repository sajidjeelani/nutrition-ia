<?php

namespace App\Services\Portal;

interface PatientInvitationSender
{
    public function developmentLink(string $token, string $locale): string;
}
