<?php

declare(strict_types=1);

namespace App\Models;

use App\MailCenter\Delivery\DeliveryState;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class MailDelivery extends Model
{
    protected $fillable = ['mail_account_id', 'draft_id', 'message', 'state', 'attempts', 'dispatch_at'];

    protected function casts(): array
    {
        return ['message' => 'encrypted:array', 'dispatch_at' => 'immutable_datetime'];
    }

    public function mailbox(): BelongsTo
    {
        return $this->belongsTo(MailAccount::class, 'mail_account_id');
    }

    public function draft(): BelongsTo
    {
        return $this->belongsTo(MailDraft::class, 'draft_id');
    }

    public function canRequeue(): bool
    {
        // A failed record from an older worker may represent an ambiguous response.
        return $this->state === DeliveryState::Cancelled->value
            || ($this->state === DeliveryState::Failed->value && ($this->message['retry_after_review'] ?? false) === true);
    }

    public function reviewRevision(): ?string
    {
        return $this->canRequeue() ? hash('sha256', $this->state.':'.$this->getRawOriginal('message')) : null;
    }

    /** @return Builder<self> */
    public static function forOwner(int $owner): Builder
    {
        return self::query()->whereHas('mailbox', fn (Builder $mailbox) => $mailbox->where('user_id', $owner));
    }
}
