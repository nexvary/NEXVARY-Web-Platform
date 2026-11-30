<?php

declare(strict_types=1);

namespace App\MailCenter\Confidential;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class ConfidentialMessages
{
    public const MAX_SECONDS = 30 * 24 * 60 * 60;

    /**
     * @return array{id: int, token: string}
     */
    public function create(int $owner, string $subject, string $body, int $seconds, bool $startOnOpen, ?int $openLimit): array
    {
        $this->requireEnabled();

        if ($seconds < 60 || $seconds > self::MAX_SECONDS || ($openLimit !== null && ($openLimit < 1 || $openLimit > 1000))) {
            throw new InvalidArgumentException('Invalid confidential message access limits.');
        }

        $now = now()->timestamp;
        $token = bin2hex(random_bytes(32));
        $message = ConfidentialMessage::query()->create([
            'user_id' => $owner,
            'token_hash' => hash('sha256', $token),
            'payload' => ['subject' => $subject, 'body' => $body],
            'lifetime_seconds' => $seconds,
            'absolute_expiry' => $now + self::MAX_SECONDS,
            'expires_at' => $startOnOpen ? null : $now + $seconds,
            'open_limit' => $openLimit,
        ]);

        return ['id' => $message->id, 'token' => $token];
    }

    public function revoke(int $owner, int $id): void
    {
        $this->requireEnabled();

        $message = ConfidentialMessage::query()->where('user_id', $owner)->findOrFail($id);
        ConfidentialMessage::query()->whereKey($message->id)->whereNull('revoked_at')
            ->update(['revoked_at' => now()->timestamp]);
    }

    /**
     * Consume an opening after the caller has confirmed the recipient's intent.
     *
     * @return array{subject: string, body: string}|null
     */
    public function redeem(string $token): ?array
    {
        $this->requireEnabled();

        if (! preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return null;
        }

        $hash = hash('sha256', $token);

        return DB::transaction(function () use ($hash): ?array {
            $now = now()->timestamp;
            $changed = ConfidentialMessage::query()->where('token_hash', $hash)
                ->whereNull('revoked_at')->where('absolute_expiry', '>', $now)
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', $now))
                ->where(fn ($query) => $query->whereNull('open_limit')->orWhereColumn('open_count', '<', 'open_limit'))
                ->update([
                    'first_opened_at' => DB::raw('COALESCE(first_opened_at, '.$now.')'),
                    'expires_at' => DB::raw('COALESCE(expires_at, CASE WHEN '.$now.' + lifetime_seconds < absolute_expiry THEN '.$now.' + lifetime_seconds ELSE absolute_expiry END)'),
                    'open_count' => DB::raw('open_count + 1'),
                ]);

            return $changed === 1
                ? ConfidentialMessage::query()->where('token_hash', $hash)->firstOrFail()->payload
                : null;
        });
    }

    private function requireEnabled(): void
    {
        abort_unless(config('nexvary.edition') === 'mail-center' && config('mail-center.confidential'), 404);
    }
}
