<?php
namespace App\Services\Portal;
final class DisabledPatientInvitationSender implements PatientInvitationSender
{
    public function developmentLink(string $token, string $locale): string
    {
        abort(503, __('portal.delivery_unavailable'));
    }
}
