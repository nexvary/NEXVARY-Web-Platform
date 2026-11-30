<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class MailDraft extends Model
{
    protected $fillable = ['recipients', 'recipient_groups', 'subject', 'body'];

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
        ];
    }
}
