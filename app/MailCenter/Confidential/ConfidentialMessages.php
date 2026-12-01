<?php

declare(strict_types=1);

namespace App\MailCenter\Confidential;

use App\MailCenter\StandaloneModules;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

final class ConfidentialMessages
{
    public const MAX_SECONDS = 30 * 24 * 60 * 60;

    public const MAX_PASSWORD_BYTES = 72;

    private const MAX_CODE_ATTEMPTS = 10;

    /**
     * @param  list<array{name: string, contents: string}>  $attachments
     * @return array{id: int, token: string}
     */
    public function create(
        int $owner,
        string $subject,
        string $body,
        int $seconds,
        bool $startOnOpen,
        ?int $openLimit,
        ?string $html = null,
        ?string $password = null,
        array $attachments = [],
        ?string $noticeKey = null,
        ?string $readerCode = null,
        ?string $recipient = null,
        ?string $readerLabel = null,
        ?string $readerColor = null,
        bool $googleRecipient = false,
        ?string $readerHost = null,
    ): array {
        $this->requireEnabled();

        if ($seconds < 60 || $seconds > self::MAX_SECONDS || ($openLimit !== null && ($openLimit < 1 || $openLimit > 1000))) {
            throw new InvalidArgumentException('Invalid confidential message access limits.');
        }

        $payload = ['subject' => $subject, 'body' => $body];
        if ($readerLabel !== null || $readerColor !== null) {
            $payload['reader_brand'] = ['label' => $readerLabel, 'color' => $readerColor];
        }
        if ($html !== null) {
            $payload['html'] = $html;
        }
        if ($attachments !== []) {
            $payload['attachments'] = $attachments;
        }
        if ($password !== null) {
            $payload['password_hash'] = Hash::make($password);
        }

        if ($readerCode !== null || $googleRecipient) {
            $payload['recipient_hash'] = $this->recipientHash($recipient ?? '');
        }
        if ($readerCode !== null) {
            $payload['code_hash'] = Hash::make($readerCode);
        }
        if ($googleRecipient) {
            $payload['google_recipient'] = true;
        }

        if ($readerHost !== null) {
            $payload['reader_host'] = $readerHost;
        }

        $now = now()->timestamp;
        $token = bin2hex(random_bytes(32));
        $message = ConfidentialMessage::query()->create([
            'user_id' => $owner,
            'token_hash' => hash('sha256', $token),
            'payload' => $payload,
            'lifetime_seconds' => $seconds,
            'absolute_expiry' => $now + self::MAX_SECONDS,
            'expires_at' => $startOnOpen ? null : $now + $seconds,
            'open_limit' => $openLimit,
            ...($noticeKey === null ? [] : ['notice_key' => $noticeKey]),
        ]);

        return ['id' => $message->id, 'token' => $token];
    }

    public function revoke(int $owner, int $id): bool
    {
        $this->requireEnabled();

        $message = ConfidentialMessage::query()->where('user_id', $owner)->findOrFail($id);

        return ConfidentialMessage::query()->whereKey($message->id)->whereNull('revoked_at')
            ->update(['revoked_at' => now()->timestamp]) === 1;
    }

    /**
     * Consume an opening after the caller has confirmed the recipient's intent.
     *
     * @param  (Closure(int): void)|null  $onOpened
     * @return array{subject: string, body: string, html?: string, attachments?: list<array{name: string, contents: string}>}|null
     */
    public function redeem(string $token, ?string $password = null, ?Closure $onOpened = null, ?string $readerCode = null, ?string $recipient = null, ?string $verifiedAddress = null, ?string $readerHost = null): ?array
    {
        $this->requireEnabled();

        if (! preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return null;
        }

        $hash = hash('sha256', $token);
        $record = $this->openings($hash, now()->timestamp)->first();
        if ($record === null) {
            return null;
        }

        $payload = $record->payload;
        if (($payload['reader_host'] ?? null) !== $readerHost || ($readerHost !== null
            && ! app(ConfidentialDomains::class)->verified($readerHost, (int) $record->user_id))) {
            return null;
        }
        if (isset($payload['password_hash']) && ($password === null || strlen($password) > self::MAX_PASSWORD_BYTES
            || str_contains($password, "\0") || ! Hash::check($password, $payload['password_hash']))) {
            return null;
        }

        if (($payload['google_recipient'] ?? false) && ($verifiedAddress === null
            || ! hash_equals($payload['recipient_hash'], $this->recipientHash($verifiedAddress)))) {
            return null;
        }

        if (isset($payload['code_hash'])) {
            if ($readerCode === null || ! preg_match('/^[0-9]{8}$/D', $readerCode)
                || $this->openings($hash, now()->timestamp)->where('code_attempts', '<', self::MAX_CODE_ATTEMPTS)->increment('code_attempts') !== 1
                || ! hash_equals($payload['recipient_hash'], $this->recipientHash($recipient ?? ''))
                || ! Hash::check($readerCode, $payload['code_hash'])) {
                return null;
            }
        }

        $changed = DB::transaction(function () use ($hash, $record, $onOpened, $readerHost): int {
            // Check the deadline, domain and opening limit again after password verification.
            $now = now()->timestamp;
            $eligible = $this->openings($hash, $now);
            if ($readerHost !== null) {
                $eligible->whereExists(fn (QueryBuilder $query) => $query->selectRaw('1')->from('mail_confidential_domains')
                    ->where('hostname', $readerHost)->where('user_id', $record->user_id)
                    ->where('verified_at', '>', now()->subDays(30)->timestamp));
            }
            $changed = $eligible->update([
                'first_opened_at' => DB::raw('COALESCE(first_opened_at, '.$now.')'),
                'expires_at' => DB::raw('COALESCE(expires_at, CASE WHEN '.$now.' + lifetime_seconds < absolute_expiry THEN '.$now.' + lifetime_seconds ELSE absolute_expiry END)'),
                'open_count' => DB::raw('open_count + 1'),
            ]);

            if ($changed === 1 && $onOpened !== null) {
                $onOpened((int) $record->id);
            }

            return $changed;
        }, 3);

        unset($payload['password_hash'], $payload['code_hash'], $payload['recipient_hash'], $payload['google_recipient'], $payload['reader_host']);

        return $changed === 1 ? $payload : null;
    }

    public function needsGoogleIdentity(string $token, ?string $address = null): bool
    {
        $this->requireEnabled();
        if (! preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return false;
        }
        $payload = $this->openings(hash('sha256', $token), now()->timestamp)->first()?->payload ?? [];

        return ($payload['google_recipient'] ?? false) && ($address === null
            || hash_equals($payload['recipient_hash'], $this->recipientHash($address)));
    }

    /** @return array{name: string, contents: string, messageId: int}|null */
    public function attachment(string $hash, int $index, ?string $readerHost = null): ?array
    {
        $this->requireEnabled();

        $record = $this->active($hash, now()->timestamp)->where('open_count', '>', 0)->first();
        if ($record === null || ($record->payload['reader_host'] ?? null) !== $readerHost || ($readerHost !== null
            && ! app(ConfidentialDomains::class)->verified($readerHost, (int) $record->user_id))) {
            return null;
        }
        $attachment = $record?->payload['attachments'][$index] ?? null;

        return $attachment === null ? null : $attachment + ['messageId' => (int) $record->id];
    }

    public function canNotify(int $owner, int $id): bool
    {
        if (! StandaloneModules::enabled('confidential')) {
            return false;
        }
        $record = ConfidentialMessage::query()->whereKey($id)->where('user_id', $owner)
            ->whereNotNull('notice_key')->whereNull('revoked_at')->where('absolute_expiry', '>', now()->timestamp)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()->timestamp))
            ->where('open_count', 0)->first();
        $host = $record?->payload['reader_host'] ?? null;

        return $record !== null && ($host === null || app(ConfidentialDomains::class)->verified($host, $owner));
    }

    /** @return Builder<ConfidentialMessage> */
    private function openings(string $hash, int $now): Builder
    {
        return $this->active($hash, $now)
            ->where(fn ($query) => $query->whereNull('open_limit')->orWhereColumn('open_count', '<', 'open_limit'));
    }

    /** @return Builder<ConfidentialMessage> */
    private function active(string $hash, int $now): Builder
    {
        return ConfidentialMessage::query()->where('token_hash', $hash)
            ->whereNull('revoked_at')->where('absolute_expiry', '>', $now)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', $now));
    }

    private function recipientHash(string $address): string
    {
        $address = trim($address);
        $at = strrpos($address, '@');
        $canonical = $at === false ? $address : substr($address, 0, $at + 1).strtolower(substr($address, $at + 1));

        return hash_hmac('sha256', $canonical, (string) config('app.key'));
    }

    private function requireEnabled(): void
    {
        abort_unless(StandaloneModules::enabled('confidential'), 404);
    }
}
