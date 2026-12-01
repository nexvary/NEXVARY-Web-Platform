<?php

declare(strict_types=1);

namespace App\MailCenter\Confidential;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ConfidentialRetention
{
    public const DAYS = [0, 7, 30, 90];

    private const KEY = 'mail_center.confidential.retention_days';

    public function days(): int
    {
        $days = (int) DB::table('site_settings')->where('key', self::KEY)->value('value');

        return in_array($days, self::DAYS, true) ? $days : 0;
    }

    public function configure(int $days): void
    {
        DB::table('site_settings')->upsert([[
            'key' => self::KEY,
            'value' => (string) $days,
            'is_secret' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]], ['key'], ['value', 'updated_at']);
    }

    public function delete(int $owner, int $id): bool
    {
        return $this->closedBy(now()->timestamp)->where('user_id', $owner)->whereKey($id)->delete() === 1;
    }

    public function prune(): int
    {
        if (config('nexvary.edition') !== 'mail-center' || ! Schema::hasTable('mail_confidential_messages') || ($days = $this->days()) === 0) {
            return 0;
        }

        $deadline = now()->subDays($days)->timestamp;
        $ids = $this->closedBy($deadline)->orderBy('id')->limit(250)->pluck('id');

        return $this->closedBy($deadline)->whereKey($ids->all())->delete();
    }

    /** @return Builder<ConfidentialMessage> */
    private function closedBy(int $deadline): Builder
    {
        return ConfidentialMessage::query()->where(fn (Builder $query) => $query
            ->where('revoked_at', '<=', $deadline)
            ->orWhere('absolute_expiry', '<=', $deadline)
            ->orWhere('expires_at', '<=', $deadline));
    }
}
