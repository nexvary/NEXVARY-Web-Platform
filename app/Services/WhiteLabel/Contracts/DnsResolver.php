<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel\Contracts;

interface DnsResolver
{
    public function addresses(string $host): array;
}
