<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\WhiteLabel\SignedLicense;
use App\Support\Brand;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class WhiteLabelLicenseController
{
    public function index(Request $request, SignedLicense $license): View
    {
        abort_unless(Brand::enabled(), 404);

        $locale = app()->getLocale();
        $brand  = ['name' => config('white-label.name', 'SiteOS'), 'logo' => config('white-label.logo', '/assets/white-label/mark.svg')];
        $status = $license->status();

        return view('white-label.license', compact('locale', 'brand', 'status'));
    }
}
