<?php

declare(strict_types=1);

namespace App\Http\Controllers\Business\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessBundle;
use App\Models\BusinessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class BusinessServiceAdminController extends Controller
{
    public function index(Request $request): View
    {
        $services = BusinessService::orderBy('sort_order')->get();
        $bundles = BusinessBundle::with('services')->orderBy('sort_order')->get();

        return view('admin.business.catalog', compact('services', 'bundles'));
    }

    public function updateService(Request $request, int $id): RedirectResponse
    {
        $service = BusinessService::findOrFail($id);
        $validated = $request->validate([
            'name_en' => ['required', 'string', 'max:160'],
            'name_ar' => ['required', 'string', 'max:160'],
            'short_description_en' => ['nullable', 'string', 'max:1000'],
            'short_description_ar' => ['nullable', 'string', 'max:1000'],
            'available' => ['boolean'],
            'purchasable' => ['boolean'],
            'quote_only' => ['boolean'],
            'price_usd' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'third_party_fee_usd' => ['nullable', 'numeric', 'min:0', 'max:99999'],
        ]);

        $service->update($validated);

        return back()->with('success', 'Service updated.');
    }

    public function updateBundlePrice(Request $request, int $id): RedirectResponse
    {
        $bundle = BusinessBundle::findOrFail($id);
        $validated = $request->validate([
            'bundle_price_usd' => ['required', 'numeric', 'min:0', 'max:99999'],
            'price_approved' => ['required', 'boolean'],
        ]);

        $bundle->update($validated);

        return back()->with('success', 'Bundle price updated.');
    }
}
