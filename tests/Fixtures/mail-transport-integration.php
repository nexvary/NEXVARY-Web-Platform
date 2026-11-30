<?php

declare(strict_types=1);

require dirname(__DIR__, 2).'/vendor/autoload.php';

use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\MailCenter\Transport\CustomMailProbe;
use App\MailCenter\Transport\MailEndpointResolver;

if (PHP_SAPI !== 'cli' || getenv('NEXVARY_MAIL_TRANSPORT_TESTS') !== '1') {
    exit(1);
}

$resolver = new class extends MailEndpointResolver
{
    public function resolve(string $host): string
    {
        return '127.0.0.1';
    }
};
$probe = new CustomMailProbe($resolver);
$settings = [
    'smtp_host' => 'smtp.fixture.test',
    'imap_host' => 'imap.fixture.test',
    'smtp_port' => 465,
    'smtp_password' => 'smtp-fixture',
    'imap_password' => 'imap-fixture',
];
$probe->verify('owner@example.test', $settings);
echo "PASS TLS SMTP AUTH and TLS IMAP LOGIN\n";
foreach ([
    ['smtp_host' => 'wrong.fixture.test'],
    ['smtp_password' => 'wrong-secret'],
    ['imap_password' => 'wrong-secret'],
] as $invalid) {
    try {
        $probe->verify('owner@example.test', $invalid + $settings);
        throw new RuntimeException('Failed to reject invalid fixture');
    } catch (ProviderAuthorizationFailed) {
    }
}
echo "PASS hostname and credentials rejected\n";
