<?php

namespace App\Services\Audit;

final class AuditStorageException extends \RuntimeException
{
    public function __construct() { parent::__construct('Required audit storage is unavailable.'); }
}
