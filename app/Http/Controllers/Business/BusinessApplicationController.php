<?php

declare(strict_types=1);

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\BusinessOrder;
use App\Services\Business\OrderManager;
use App\Services\Business\ServiceCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class BusinessApplicationController extends Controller
{
    public function __construct(
        private readonly OrderManager $orders,
        private readonly ServiceCatalog $catalog,
    ) {}

    public function create(Request $request): View
    {
        $ar = app()->getLocale() === 'ar';
        $services = $this->catalog->availableServices();
        $bundle = $this->catalog->featuredBundle();
        $step = max(1, min(6, (int) $request->query('step', 1)));
        $draft = $request->session()->get('business_draft', []);

        return view('business.apply', compact('ar', 'services', 'bundle', 'step', 'draft'));
    }

    public function store(Request $request): RedirectResponse
    {
        $step = (int) $request->input('step', 1);
        $draft = $request->session()->get('business_draft', []);

        $draft = array_merge($draft, $this->validateStep($request, $step));
        $request->session()->put('business_draft', $draft);

        if ($step >= 5) {
            return $this->submitOrder($request, $draft);
        }

        return redirect()->route('business.apply', ['step' => $step + 1]);
    }

    private function validateStep(Request $request, int $step): array
    {
        return match ($step) {
            1 => $request->validate([
                'customer_name' => ['required', 'string', 'max:200'],
                'customer_email' => ['required', 'email', 'max:254'],
                'customer_country' => ['nullable', 'string', 'size:2'],
                'preferred_language' => ['required', Rule::in(['en', 'ar'])],
                'customer_type' => ['required', Rule::in(['individual', 'company', 'freelancer', 'startup'])],
            ]),
            2 => $request->validate([
                'service_ids' => ['required', 'array', 'min:1', 'max:20'],
                'service_ids.*' => ['integer', 'exists:business_services,id'],
                'bundle_id' => ['nullable', 'integer', 'exists:business_service_bundles,id'],
            ]),
            3 => $request->validate([
                'company_name_preferred' => ['nullable', 'string', 'max:200'],
                'company_name_alt1' => ['nullable', 'string', 'max:200'],
                'company_name_alt2' => ['nullable', 'string', 'max:200'],
                'entity_type' => ['nullable', Rule::in(['llc', 'corporation'])],
                'business_activity' => ['nullable', 'string', 'max:500'],
                'company_already_formed' => ['boolean'],
            ]),
            4 => $request->validate([
                'desired_domain' => ['nullable', 'string', 'max:255'],
                'domain_already_owned' => ['boolean'],
                'hosting_already_owned' => ['boolean'],
                'website_language' => ['nullable', Rule::in(['en', 'ar', 'both'])],
                'siteos_package' => ['nullable', Rule::in(['standard', 'assisted', 'none'])],
            ]),
            5 => $request->validate([
                'consent_terms' => ['required', 'accepted'],
                'consent_scope' => ['required', 'accepted'],
            ]),
            default => [],
        };
    }

    private function submitOrder(Request $request, array $draft): RedirectResponse
    {
        try {
            $order = $this->orders->createDraft($draft, $request->user()?->id);
            $submitted = $this->orders->submit($order);
            $request->session()->forget('business_draft');

            return redirect()->route('business.order.confirmation', ['ref' => $submitted->reference]);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['_order' => $e->getMessage()]);
        }
    }
}
