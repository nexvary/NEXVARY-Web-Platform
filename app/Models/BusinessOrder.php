<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class BusinessOrder extends Model
{
    public const STATUSES = [
        'draft', 'awaiting_review', 'awaiting_documents', 'awaiting_payment',
        'payment_confirmed', 'in_progress', 'waiting_third_party',
        'customer_action_required', 'completed', 'cancelled', 'refunded',
    ];

    protected $fillable = [
        'reference', 'user_id', 'status',
        'customer_name', 'customer_email', 'customer_country',
        'preferred_language', 'customer_type',
        'company_name_preferred', 'company_name_alt1', 'company_name_alt2',
        'entity_type', 'business_activity', 'company_already_formed',
        'desired_domain', 'domain_already_owned', 'hosting_already_owned',
        'website_language', 'siteos_package',
        'quoted_services_total', 'quoted_third_party_fees', 'quoted_grand_total', 'currency',
        'bundle_id', 'internal_notes', 'assigned_to',
        'submitted_at', 'completed_at', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'company_already_formed' => 'boolean',
            'domain_already_owned' => 'boolean',
            'hosting_already_owned' => 'boolean',
            'quoted_services_total' => 'decimal:2',
            'quoted_third_party_fees' => 'decimal:2',
            'quoted_grand_total' => 'decimal:2',
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bundle(): BelongsTo
    {
        return $this->belongsTo(BusinessBundle::class, 'bundle_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BusinessOrderItem::class, 'order_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(BusinessOrderStatus::class, 'order_id')->orderBy('created_at');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(BusinessDocument::class, 'order_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(BusinessMessage::class, 'order_id')->orderBy('created_at');
    }

    public function statusLabel(string $locale = 'en'): string
    {
        $labels = [
            'draft' => ['en' => 'Draft', 'ar' => 'مسودة'],
            'awaiting_review' => ['en' => 'Awaiting Review', 'ar' => 'قيد المراجعة'],
            'awaiting_documents' => ['en' => 'Awaiting Documents', 'ar' => 'بانتظار المستندات'],
            'awaiting_payment' => ['en' => 'Awaiting Payment', 'ar' => 'بانتظار الدفع'],
            'payment_confirmed' => ['en' => 'Payment Confirmed', 'ar' => 'تم تأكيد الدفع'],
            'in_progress' => ['en' => 'In Progress', 'ar' => 'جارٍ التنفيذ'],
            'waiting_third_party' => ['en' => 'Waiting for Third Party', 'ar' => 'بانتظار جهة خارجية'],
            'customer_action_required' => ['en' => 'Customer Action Required', 'ar' => 'يتطلب إجراءً من العميل'],
            'completed' => ['en' => 'Completed', 'ar' => 'مكتمل'],
            'cancelled' => ['en' => 'Cancelled', 'ar' => 'ملغي'],
            'refunded' => ['en' => 'Refunded', 'ar' => 'مسترد'],
        ];

        return $labels[$this->status][$locale] ?? $this->status;
    }

    public static function generateReference(): string
    {
        $year = date('Y');
        $last = static::where('reference', 'like', "NBL-{$year}-%")->max('reference');
        $seq = $last ? ((int) substr($last, -4) + 1) : 1;

        return sprintf('NBL-%s-%04d', $year, $seq);
    }
}
