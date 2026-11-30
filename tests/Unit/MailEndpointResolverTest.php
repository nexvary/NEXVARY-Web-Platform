<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\MailCenter\Transport\MailEndpointResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MailEndpointResolverTest extends TestCase
{
    public function test_resolver_returns_the_checked_numeric_address(): void
    {
        $this->assertSame('93.184.216.34', $this->resolver(['93.184.216.34'])->resolve('mail.example.test'));
    }

    #[DataProvider('blocked')]
    public function test_unsafe_host_or_addresses_are_rejected(string $host, array $addresses): void
    {
        $this->expectException(ProviderAuthorizationFailed::class);
        $this->resolver($addresses)->resolve($host);
    }

    public static function blocked(): array
    {
        return [
            ['127.0.0.1', ['93.184.216.34']],
            ['unix:///tmp/mail.sock', ['93.184.216.34']],
            ['mail.localhost', ['93.184.216.34']],
            ['mail.example.test', []],
            ['mail.example.test', ['10.10.10.10']],
            ['mail.example.test', ['169.254.169.254']],
            ['mail.example.test', ['fd00::1']],
            ['mail.example.test', ['::ffff:7f00:1']],
            ['mail.example.test', ['64:ff9b::7f00:1']],
            ['mail.example.test', ['93.184.216.34', '192.168.0.1']],
        ];
    }

    private function resolver(array $addresses): MailEndpointResolver
    {
        return new class($addresses) extends MailEndpointResolver
        {
            public function __construct(private readonly array $addresses) {}

            protected function lookup(string $host): array
            {
                return $this->addresses;
            }
        };
    }
}
