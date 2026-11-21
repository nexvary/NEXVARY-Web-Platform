<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class BusinessMessage extends Model
{
    protected $fillable = [
        'order_id', 'from', 'author_label', 'body',
        'read_by_customer', 'read_by_admin',
    ];

    protected function casts(): array
    {
        return [
            'read_by_customer' => 'boolean',
            'read_by_admin' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(BusinessOrder::class, 'order_id');
    }
}
