<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use App\Services\WhiteLabel\Contracts\LicenseProvider;

final class DevelopmentLicense implements LicenseProvider
{
    public function status(): array
    {
        return ['status' => 'commercial_terms_pending', 'commercial_license_issued' => false, 'core_available' => true];
    }
}
