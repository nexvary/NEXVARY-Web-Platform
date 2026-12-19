<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class MailDraft extends Model
{
    public const PLAIN_TEXT = 'text';

    public const FORMATTED = 'markdown';

    public const FORMATS = [self::PLAIN_TEXT, self::FORMATTED];

    public const RICH_TEXT = 'html';

    public const DRAFT_FORMATS = [...self::FORMATS, self::RICH_TEXT];

    protected $attributes = ['body_format' => self::PLAIN_TEXT];

    protected $fillable = ['recipients', 'recipient_groups', 'subject', 'body', 'body_format', 'reply_context'];

    public function attachments(): HasMany
    {
        return $this->hasMany(MailAttachment::class);
    }

    protected function casts(): array
    {
        return [
            'recipients' => 'encrypted:array',
            'recipient_groups' => 'encrypted:array',
            'subject' => 'encrypted',
            'body' => 'encrypted',
            'reply_context' => 'encrypted:array',
        ];
    }
}
