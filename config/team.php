<?php

return [
    // Staff invitation lifetime. Long enough for a colleague to act, short for a bearer link.
    'invitation_hours' => (int) env('STAFF_INVITATION_HOURS', 72),
    // Creation/reissue limits per inviting user and per practice (outbound-email protection).
    'invitations_per_minute' => 5,
    'invitations_per_hour_per_practice' => 30,
];
