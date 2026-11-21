<?php

declare(strict_types=1);

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\BusinessBundle;
use App\Models\BusinessService;
use App\Services\Business\ServiceCatalog;
use App\Support\PublicLocales;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class BusinessLaunchController extends Controller
{
    public function __construct(private readonly ServiceCatalog $catalog) {}

    public function index(Request $request): View
    {
        $ar = app()->getLocale() === 'ar';
        $services = $this->catalog->availableServices();
        $bundle = $this->catalog->featuredBundle();

        return view('business.index', compact('ar', 'services', 'bundle'));
    }

    public function pricing(Request $request): View
    {
        $ar = app()->getLocale() === 'ar';
        $services = $this->catalog->availableServices();
        $bundles = $this->catalog->activeBundles();

        return view('business.pricing', compact('ar', 'services', 'bundles'));
    }

    public function companyFormation(Request $request): View
    {
        $ar = app()->getLocale() === 'ar';

        return view('business.company-formation', compact('ar'));
    }

    public function einAssistance(Request $request): View
    {
        $ar = app()->getLocale() === 'ar';

        return view('business.ein-assistance', compact('ar'));
    }

    public function domainHosting(Request $request): View
    {
        $ar = app()->getLocale() === 'ar';

        return view('business.domain-hosting', compact('ar'));
    }

    public function websiteSetup(Request $request): View
    {
        $ar = app()->getLocale() === 'ar';

        return view('business.website-setup', compact('ar'));
    }
}
