<?php

declare(strict_types=1);

namespace App\MailCenter\Domains;

final class DomainDiagnostics
{
    public function __construct(private readonly DnsLookup $dns) {}

    public const DOMAIN = '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?$/iD';

    public function senderVerified(int $owner, string $address): bool
    {
        $separator = strrpos($address, '@');
        $domain = $separator === false ? '' : strtolower(substr($address, $separator + 1));

        return strlen($domain) <= 230 && preg_match(self::DOMAIN, $domain) === 1
            && $this->ownership($owner, $domain)['verified'];
    }

    private function ownership(int $owner, string $domain): array
    {
        $challenge = 'nexvary-mail-verification='.hash_hmac('sha256', "domain:v1:$owner:$domain", (string) config('app.key'));
        $verificationHost = '_nexvary-mail.'.$domain;
        $records = $this->txt($verificationHost);

        return ['verificationHost' => $verificationHost, 'challenge' => $challenge, 'verified' => in_array($challenge, $records ?? [], true)];
    }

    public function inspect(int $owner, string $domain, ?string $selector): array
    {
        $dkimHost = $selector ? $selector.'._domainkey.'.$domain : null;
        $spf = $this->tagged($this->txt($domain), '/^v=spf1(?:\s|$)/i');
        $dmarc = $this->tagged($this->txt('_dmarc.'.$domain), '/^v=DMARC1(?:;|$)/i');
        $dkim = $dkimHost ? $this->tagged($this->txt($dkimHost), '/(?:^|;)\s*p\s*=/i') : [];

        return [
            'domain' => $domain,
            'selector' => $selector,
            ...$this->ownership($owner, $domain),
            'checks' => [
                'mx' => $this->mx($domain),
                'spf' => $this->result(
                    $spf,
                    count($spf ?? []) === 1 && strcasecmp(trim($spf[0]), 'v=spf1') !== 0,
                ),
                'dmarc' => $this->result(
                    $dmarc,
                    count($dmarc ?? []) === 1 && in_array(strtolower($this->tags($dmarc[0])['p'] ?? ''), ['none', 'quarantine', 'reject'], true),
                ),
                'dkim' => $dkimHost ? $this->result(
                    $dkim,
                    count($dkim ?? []) === 1 && filled($this->tags($dkim[0])['p'] ?? '') && strcasecmp($this->tags($dkim[0])['v'] ?? 'DKIM1', 'DKIM1') === 0,
                ) : ['state' => 'selector_required', 'records' => []],
            ],
        ];
    }

    private function mx(string $domain): array
    {
        $records = $this->dns->records($domain, DNS_MX);
        if ($records === null) {
            return $this->result(null, false);
        }
        $entries = [];
        $usable = false;
        foreach (array_slice($records, 0, 20) as $record) {
            if (is_string($record['target'] ?? null) && is_int($record['pri'] ?? null)) {
                $entries[] = $record['pri'].' '.$record['target'];
                $usable = $usable || trim($record['target'], '.') !== '';
            }
        }

        return $this->result($entries, $usable);
    }

    private function txt(string $name): ?array
    {
        $rows = $this->dns->records($name, DNS_TXT);
        if ($rows === null) {
            return null;
        }

        $values = [];
        foreach (array_slice($rows, 0, 50) as $row) {
            if (is_string($row['txt'] ?? null)) {
                $values[] = mb_substr($row['txt'], 0, 2048);
            }
        }

        return $values;
    }

    private function tagged(?array $records, string $pattern): ?array
    {
        return $records === null ? null : array_values(array_filter($records, fn (string $record): bool => preg_match($pattern, $record) === 1));
    }

    private function tags(string $text): array
    {
        $tags = [];
        foreach (explode(';', $text) as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, '');
            $tags[strtolower(trim($key))] = trim($value);
        }

        return $tags;
    }

    private function result(?array $records, bool $valid): array
    {
        return [
            'state' => match (true) {
                $records === null => 'lookup_failed',
                $records === [] => 'missing',
                $valid => 'found',
                default => 'invalid',
            },
            'records' => $records ?? [],
        ];
    }
}
