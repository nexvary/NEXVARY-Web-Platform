<?php

declare(strict_types=1);

require dirname(__DIR__, 2).'/vendor/autoload.php';

use App\MailCenter\Mailbox\ImapMailboxReader;
use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\MailCenter\Transport\CustomMailProbe;
use App\MailCenter\Transport\MailEndpointResolver;
use App\Models\MailAccount;
use Illuminate\Contracts\Console\Kernel;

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

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$mailbox = new MailAccount(['address' => 'owner@example.test', 'credentials' => $settings]);
$mailbox->enabled = true;
$messages = (new ImapMailboxReader($resolver))->latest($mailbox);
if (count($messages) !== 1 || $messages[0]->remoteId !== 'imap:31:23'
    || $messages[0]->subject !== 'TLS inbox fixture' || $messages[0]->sender !== 'sender@example.test'
    || $messages[0]->unread || $messages[0]->receivedAt->format(DATE_ATOM) !== '2026-11-12T15:01:10+00:00') {
    throw new RuntimeException('IMAP mailbox data mismatch');
}
echo "PASS real loopback IMAP EXAMINE, UIDVALIDITY, FETCH literal, sender, subject, timestamp and read state\n";
