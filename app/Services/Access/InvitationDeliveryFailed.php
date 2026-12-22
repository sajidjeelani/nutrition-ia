<?php

namespace App\Services\Access;

/** Approved email delivery of a staff invitation failed; the invitation is rolled back. */
final class InvitationDeliveryFailed extends \RuntimeException {}
