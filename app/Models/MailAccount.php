<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class MailAccount extends Model
{
    protected $fillable = ['user_id', 'provider', 'remote_id_hash', 'address', 'credentials', 'access_expires_at'];

    protected $hidden = ['credentials', 'remote_id_hash'];

    protected function casts(): array
    {
        return [
            'address' => 'encrypted',
            'credentials' => 'encrypted:array',
            'access_expires_at' => 'immutable_datetime',
        ];
    }
}
