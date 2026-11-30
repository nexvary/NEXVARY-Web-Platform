<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class MailAccount extends Model
{
    protected $fillable = ['user_id', 'provider', 'remote_id_hash', 'address', 'credentials', 'access_expires_at'];

    protected $hidden = ['credentials', 'remote_id_hash'];

    public static function defaultId(int $owner): ?int
    {
        $account = DB::table('mail_account_preferences')->where('user_id', $owner)->value('mail_account_id');

        return $account === null ? null : (int) $account;
    }

    protected function casts(): array
    {
        return [
            'address' => 'encrypted',
            'enabled' => 'boolean',
            'credentials' => 'encrypted:array',
            'access_expires_at' => 'immutable_datetime',
        ];
    }
}
