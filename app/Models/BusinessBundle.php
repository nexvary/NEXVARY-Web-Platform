<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class BusinessBundle extends Model
{
    protected $table = 'business_service_bundles';

    protected $fillable = [
        'slug', 'name_en', 'name_ar', 'description_en', 'description_ar',
        'active', 'price_approved', 'bundle_price_usd', 'third_party_fees_usd',
        'featured', 'sort_order', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'price_approved' => 'boolean',
            'featured' => 'boolean',
            'bundle_price_usd' => 'decimal:2',
            'third_party_fees_usd' => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(BusinessService::class, 'business_service_bundle_items', 'bundle_id', 'service_id')
            ->withPivot(['included', 'note_en', 'note_ar', 'sort_order'])
            ->orderByPivot('sort_order');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(BusinessOrder::class, 'bundle_id');
    }

    public function localName(string $locale = 'en'): string
    {
        return $locale === 'ar' ? ($this->name_ar ?: $this->name_en) : $this->name_en;
    }

    public function individualServicesTotal(): float
    {
        return (float) $this->services()->where('business_service_bundle_items.included', true)->get()
            ->sum(fn (BusinessService $s): float => (float) ($s->price_usd ?? 0));
    }

    public function displayPrice(): ?string
    {
        if (! $this->price_approved || $this->bundle_price_usd === null) {
            return null;
        }

        return number_format((float) $this->bundle_price_usd, 2);
    }
}
