<?php

declare(strict_types=1);

namespace App\MailCenter\Transport;

use App\MailCenter\Providers\ProviderAuthorizationFailed;

class MailEndpointResolver
{
    public function resolve(string $host): string
    {
        if (! preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?$/iD', $host)
            || str_ends_with(strtolower($host), '.localhost')) {
            throw new ProviderAuthorizationFailed;
        }

        $addresses = $this->lookup($host);
        if ($addresses === []) {
            throw new ProviderAuthorizationFailed;
        }

        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)
                || preg_match('/^(?:2002:|::ffff:|64:ff9b:)/i', $address)) {
                throw new ProviderAuthorizationFailed;
            }
        }

        return $addresses[0];
    }

    /** @return list<string> */
    protected function lookup(string $host): array
    {
        $records = dns_get_record($host.'.', DNS_A | DNS_AAAA);
        $addresses = [];

        foreach ($records ?: [] as $record) {
            $address = $record['ip'] ?? $record['ipv6'] ?? null;
            if (is_string($address)) {
                $addresses[] = $address;
            }
        }

        return $addresses;
    }
}
