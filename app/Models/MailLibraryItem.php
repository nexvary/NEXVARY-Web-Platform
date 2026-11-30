<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class MailLibraryItem extends Model
{
    public const TEMPLATE_CATEGORIES = [
        'business', 'personal', 'scientific', 'research', 'academic', 'partnership', 'support',
        'collaboration', 'follow_up', 'meeting', 'university', 'research_center', 'international',
    ];

    protected $fillable = ['user_id', 'kind', 'fingerprint', 'suppressed', 'entry'];

    protected function casts(): array
    {
        return ['entry' => 'encrypted:array', 'suppressed' => 'boolean'];
    }

    /** @return Builder<self> */
    public static function forOwner(int $owner, string $kind): Builder
    {
        return self::query()->where('user_id', $owner)->where('kind', $kind);
    }

    public static function emailFingerprint(string $address): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($address)), (string) config('app.key'));
    }

    public static function anySuppressed(int $owner, array $recipients): bool
    {
        return self::forOwner($owner, 'contacts')->where('suppressed', true)
            ->whereIn('fingerprint', array_map(self::emailFingerprint(...), $recipients))->exists();
    }
}
