<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use App\Services\WhiteLabel\Contracts\LicenseProvider;
use App\Support\Brand;

final class DevelopmentLicense implements LicenseProvider
{
    public function status(): array
    {
        if (! Brand::enabled()) {
            return ['status' => 'corporate_first_party', 'commercial_license_issued' => false, 'core_available' => true];
        }

        return ['status' => 'commercial_terms_pending', 'commercial_license_issued' => false, 'core_available' => true];
    }
}
