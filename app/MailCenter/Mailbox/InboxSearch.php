<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use App\Models\MailMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class InboxSearch
{
    public const CANDIDATES = 1000;

    /**
     * @param  Builder<MailMessage>  $messages
     * @param  array<string, string|null>  $filters
     * @return array{matches: Collection<int, MailMessage>, limited: bool}
     */
    public function matching(Builder $messages, array $filters): array
    {
        $messages->when($filters['mail_search_after'] ?? null, fn (Builder $query, string $after) => $query->where('received_at', '>=', $after.' 00:00:00'))
            ->when($filters['mail_search_before'] ?? null, fn (Builder $query, string $before) => $query->where('received_at', '<=', $before.' 23:59:59'));

        $terms = array_filter([
            'sender' => $filters['mail_search_sender'] ?? null,
            'subject' => $filters['mail_search_subject'] ?? null,
            'snippet' => $filters['mail_search_preview'] ?? null,
        ], static fn (?string $term): bool => $term !== null);

        $matches = collect();
        $examined = 0;
        $limited = false;
        foreach ($messages->limit(self::CANDIDATES + 1)->cursor() as $message) {
            if ($examined++ === self::CANDIDATES) {
                $limited = true;
                break;
            }
            foreach ($terms as $field => $term) {
                if (mb_stripos((string) $message->{$field}, $term) === false) {
                    continue 2;
                }
            }
            $matches->push($message);
        }

        return ['matches' => $matches, 'limited' => $limited];
    }
}
