<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class MailMessage extends Model
{
    protected $fillable = [
        'mail_account_id', 'remote_id_hash', 'remote_id', 'sender', 'subject', 'snippet', 'received_at', 'unread', 'starred', 'thread_key',
    ];

    protected $hidden = ['remote_id_hash', 'remote_id', 'thread_key'];

    protected function casts(): array
    {
        return [
            'remote_id' => 'encrypted',
            'sender' => 'encrypted',
            'subject' => 'encrypted',
            'snippet' => 'encrypted',
            'received_at' => 'immutable_datetime',
            'unread' => 'boolean',
            'starred' => 'boolean',
        ];
    }
}
