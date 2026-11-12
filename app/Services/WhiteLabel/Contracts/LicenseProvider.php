<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel\Contracts;

interface LicenseProvider
{
    /** Must remain locally available when any optional licensing service is offline. */
    public function status(): array;
}
