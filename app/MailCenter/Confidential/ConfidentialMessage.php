<?php

declare(strict_types=1);

namespace App\MailCenter\Confidential;

use Illuminate\Database\Eloquent\Model;

final class ConfidentialMessage extends Model
{
    protected $table = 'mail_confidential_messages';

    protected $fillable = ['user_id', 'token_hash', 'payload', 'lifetime_seconds', 'absolute_expiry', 'expires_at', 'open_limit'];

    protected $hidden = ['payload', 'token_hash'];

    protected function casts(): array
    {
        return ['payload' => 'encrypted:array'];
    }
}
