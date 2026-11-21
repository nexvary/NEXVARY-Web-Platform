<?php

declare(strict_types=1);

namespace App\Services\Business;

use App\Models\BusinessBundle;
use App\Models\BusinessService;
use Illuminate\Database\Eloquent\Collection;

final class ServiceCatalog
{
    /** All available services ordered by sort_order. */
    public function availableServices(): Collection
    {
        return BusinessService::available()->get();
    }

    /** Featured bundle if published and price approved, else null. */
    public function featuredBundle(): ?BusinessBundle
    {
        return BusinessBundle::where('active', true)
            ->where('featured', true)
            ->first();
    }

    /** All active bundles. */
    public function activeBundles(): Collection
    {
        return BusinessBundle::where('active', true)->orderBy('sort_order')->get();
    }

    /** Services grouped by category for the pricing page. */
    public function servicesByCategory(): array
    {
        return BusinessService::available()->get()
            ->groupBy('category')
            ->toArray();
    }

    /** Services catalog as a structured array for the configurator. */
    public function configuratorData(string $locale = 'en'): array
    {
        return BusinessService::available()->get()->map(fn (BusinessService $s): array => [
            'id' => $s->id,
            'slug' => $s->slug,
            'name' => $s->localName($locale),
            'description' => $s->localShortDescription($locale),
            'price_usd' => $s->price_usd ? (float) $s->price_usd : null,
            'third_party_fee_usd' => $s->third_party_fee_usd ? (float) $s->third_party_fee_usd : null,
            'purchasable' => $s->purchasable,
            'quote_only' => $s->quote_only,
            'category' => $s->category,
        ])->values()->all();
    }
}
