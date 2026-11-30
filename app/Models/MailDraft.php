<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class MailDraft extends Model
{
    protected $fillable = ['recipients', 'subject', 'body'];

    protected function casts(): array
    {
        return [
            'recipients' => 'encrypted:array',
            'subject' => 'encrypted',
            'body' => 'encrypted',
        ];
    }
}
