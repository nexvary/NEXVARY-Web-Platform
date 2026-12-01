<?php

declare(strict_types=1);

namespace App\MailCenter\Composition;

use App\Models\MailIdentity;
use Illuminate\Support\Facades\DB;

final class DefaultSenderIdentity
{
    private const PREFIX = 'mail_center.sender_identity.';

    /** @param list<int> $mailboxes */
    public function forMailboxes(array $mailboxes): array
    {
        $keys = array_map(static fn (int $mailbox): string => self::PREFIX.$mailbox, $mailboxes);

        return DB::table('site_settings')->whereIn('key', $keys)->pluck('value', 'key')
            ->mapWithKeys(static fn (string $identity, string $key): array => [(int) substr($key, strlen(self::PREFIX)) => (int) $identity])
            ->all();
    }

    public function update(MailIdentity $identity, bool $preferred): void
    {
        $key = self::PREFIX.$identity->mail_account_id;
        if ($preferred) {
            DB::table('site_settings')->upsert([[
                'key' => $key,
                'value' => (string) $identity->id,
                'is_secret' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]], ['key'], ['value', 'updated_at']);

            return;
        }

        DB::table('site_settings')->where('key', $key)->where('value', (string) $identity->id)->delete();
    }
}
