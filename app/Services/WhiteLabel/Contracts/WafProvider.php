<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel\Contracts;

interface WafProvider
{
    public function inspect(): array;
}
