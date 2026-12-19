<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class MailIdentity extends Model
{
    protected $fillable = ['mail_account_id', 'reply_account_id', 'label', 'display_name', 'signature', 'locale', 'active'];

    protected function casts(): array
    {
        return [
            'label' => 'encrypted',
            'display_name' => 'encrypted',
            'signature' => 'encrypted',
            'active' => 'boolean',
        ];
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
}
