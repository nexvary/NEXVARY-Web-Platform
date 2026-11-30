<?php

declare(strict_types=1);

namespace App\Models;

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

    /** @return Builder<self> */
    public static function forOwner(int $owner): Builder
    {
        return self::query()->whereHas('mailbox', fn (Builder $mailbox) => $mailbox->where('user_id', $owner));
    }
}
