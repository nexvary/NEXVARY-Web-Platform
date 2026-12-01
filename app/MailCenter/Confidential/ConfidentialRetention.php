<?php

declare(strict_types=1);

namespace App\MailCenter\Confidential;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ConfidentialRetention
{
    public const DAYS = [0, 7, 30, 90];

    private const PREFIX = 'mail_center.confidential.retention_days.';

    public function days(int $owner): int
    {
        $days = (int) DB::table('site_settings')->where('key', self::PREFIX.$owner)->value('value');

        return in_array($days, self::DAYS, true) ? $days : 0;
    }

    public function configure(int $owner, int $days): void
    {
        DB::table('site_settings')->upsert([[
            'key' => self::PREFIX.$owner,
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
        if (config('nexvary.edition') !== 'mail-center' || ! Schema::hasTable('mail_confidential_messages')) {
            return 0;
        }

        $deleted = 0;
        $policies = DB::table('site_settings')->where('key', 'like', self::PREFIX.'%')
            ->whereIn('value', ['7', '30', '90'])->select(['id', 'key', 'value'])->lazyById();
        foreach ($policies as $policy) {
            $owner = substr($policy->key, strlen(self::PREFIX));
            if (! ctype_digit($owner)) {
                continue;
            }
            $deadline = now()->subDays((int) $policy->value)->timestamp;
            $query = $this->closedBy($deadline)->where('user_id', (int) $owner);
            $ids = (clone $query)->orderBy('id')->limit(250 - $deleted)->pluck('id');
            $deleted += $query->whereKey($ids->all())->delete();
            if ($deleted >= 250) {
                break;
            }
        }

        return $deleted;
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
