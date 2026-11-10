<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use App\Services\WhiteLabel\Contracts\DnsResolver;

final class NativeDnsResolver implements DnsResolver
{
    public function addresses(string $host): array
    {
        $records = dns_get_record($host, DNS_A | DNS_AAAA);

        return array_values(array_unique(array_filter(array_map(fn (array $record) => $record['ip'] ?? $record['ipv6'] ?? null, $records ?: []))));
    }
}
