<?php

declare(strict_types=1);

namespace App\MailCenter\Domains;

class DnsLookup
{
    public function records(string $host, int $type): ?array
    {
        $records = @dns_get_record($host.'.', $type);

        return is_array($records) ? $records : null;
    }
}
