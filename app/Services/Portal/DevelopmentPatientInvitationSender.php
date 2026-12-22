<?php

namespace App\Services\Portal;

final class DevelopmentPatientInvitationSender implements PatientInvitationSender
{
    public function developmentLink(string $token, string $locale): string
    {
        abort_unless(app()->environment(['local', 'testing']), 503, __('portal.delivery_unavailable'));

        return app(\App\Services\Access\AccountLinks::class)->url('patient.activate', ['locale' => $locale, 'token' => $token]);
    }
}
