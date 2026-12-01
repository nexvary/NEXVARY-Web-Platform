<?php

declare(strict_types=1);

namespace App\Models;

use App\MailCenter\Providers\PostmarkServer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class MailAccount extends Model
{
    protected $fillable = ['user_id', 'provider', 'remote_id_hash', 'address', 'credentials', 'access_expires_at'];

    protected $hidden = ['credentials', 'remote_id_hash', 'imap_sync_cursor', 'graph_inbox_cursor', 'gmail_inbox_cursor', 'mail_brand'];

    public static function defaultId(int $owner): ?int
    {
        $account = DB::table('mail_account_preferences')->where('user_id', $owner)->value('mail_account_id');

        return $account === null ? null : (int) $account;
    }

    public function scopeSendCapable(Builder $query): void
    {
        $query->where(fn (Builder $account) => $account->whereIn('provider', ['google', 'microsoft', PostmarkServer::PROVIDER])
            ->orWhere(fn (Builder $custom) => $custom->where('provider', 'custom')->whereNotNull('smtp_verified_at')));
    }

    protected function casts(): array
    {
        return [
            'mail_brand' => 'encrypted:array',
            'address' => 'encrypted',
            'enabled' => 'boolean',
            'mailbox_revision' => 'integer',
            'smtp_verified_at' => 'immutable_datetime',
            'imap_sync_cursor' => 'encrypted:array',
            'graph_inbox_cursor' => 'encrypted',
            'gmail_inbox_cursor' => 'encrypted:array',
            'last_synced_at' => 'immutable_datetime',
            'sync_failed' => 'boolean',
            'credentials' => 'encrypted:array',
            'access_expires_at' => 'immutable_datetime',
        ];
    }
}
