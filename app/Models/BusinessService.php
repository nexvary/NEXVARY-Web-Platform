<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class BusinessService extends Model
{
    protected $fillable = [
        'slug', 'name_en', 'name_ar', 'short_description_en', 'short_description_ar',
        'scope_en', 'scope_ar', 'exclusions_en', 'exclusions_ar',
        'category', 'available', 'purchasable', 'quote_only',
        'price_usd', 'third_party_fee_usd', 'fee_note_en', 'fee_note_ar',
        'sort_order', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'available' => 'boolean',
            'purchasable' => 'boolean',
            'quote_only' => 'boolean',
            'price_usd' => 'decimal:2',
            'third_party_fee_usd' => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(BusinessOrderItem::class, 'service_id');
    }

    public function localName(string $locale = 'en'): string
    {
        return $locale === 'ar' ? ($this->name_ar ?: $this->name_en) : $this->name_en;
    }

    public function localShortDescription(string $locale = 'en'): string
    {
        return $locale === 'ar'
            ? ($this->short_description_ar ?: ($this->short_description_en ?? ''))
            : ($this->short_description_en ?? '');
    }

    public function totalUsd(): ?string
    {
        if ($this->price_usd === null) {
            return null;
        }
        $total = (float) $this->price_usd + (float) ($this->third_party_fee_usd ?? 0);

        return number_format($total, 2);
    }

    public function scopeAvailable(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('available', true)->orderBy('sort_order');
    }
}
