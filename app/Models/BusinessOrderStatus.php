<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class BusinessOrderStatus extends Model
{
    protected $fillable = [
        'order_id', 'status', 'previous_status', 'note', 'changed_by', 'notify_customer',
    ];

    protected function casts(): array
    {
        return ['notify_customer' => 'boolean'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(BusinessOrder::class, 'order_id');
    }
}
