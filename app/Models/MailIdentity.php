<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class MailIdentity extends Model
{
    protected $fillable = ['mail_account_id', 'reply_account_id', 'label', 'display_name', 'signature', 'locale', 'active', 'sender_alias'];

    protected function casts(): array
    {
        return [
            'label' => 'encrypted',
            'display_name' => 'encrypted',
            'sender_alias' => 'encrypted',
            'signature' => 'encrypted',
            'active' => 'boolean',
        ];
    }

    public function senderAddress(): string
    {
        return $this->sender_alias ?? $this->mailbox->address;
    }

    public function mailbox(): BelongsTo
    {
        return $this->belongsTo(MailAccount::class, 'mail_account_id');
    }

    public function replyMailbox(): BelongsTo
    {
        return $this->belongsTo(MailAccount::class, 'reply_account_id');
    }

    /** @return Builder<self> */
    public static function forOwner(int $ownerId): Builder
    {
        return self::query()->whereHas('mailbox', fn (Builder $query) => $query->where('user_id', $ownerId));
    }

    /** @return Builder<self> */
    public static function availableTo(int $ownerId): Builder
    {
        return self::forOwner($ownerId)->where('active', true)
            ->whereHas('mailbox', fn (Builder $mailbox) => $mailbox->where('enabled', true)->sendCapable())
            ->orderBy('id');
    }
}
