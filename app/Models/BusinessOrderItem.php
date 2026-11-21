<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class BusinessOrderItem extends Model
{
    protected $fillable = [
        'order_id', 'service_id', 'service_snapshot_name',
        'quoted_price_usd', 'quoted_third_party_fee_usd',
        'fulfillment_status', 'fulfillment_notes', 'fulfilled_at',
    ];

    protected function casts(): array
    {
        return [
            'quoted_price_usd' => 'decimal:2',
            'quoted_third_party_fee_usd' => 'decimal:2',
            'fulfilled_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(BusinessOrder::class, 'order_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(BusinessService::class, 'service_id');
    }
}
