<?php

declare(strict_types=1);

require dirname(__DIR__, 2).'/vendor/autoload.php';

use App\Http\Controllers\MailCenter\InboxController;
use App\MailCenter\Database\MailSchema;
use App\MailCenter\Delivery\DispatchOutbox;
use App\MailCenter\Domains\DnsLookup;
use App\MailCenter\Mailbox\AccountAccess;
use App\MailCenter\Mailbox\ImapMailboxReader;
use App\MailCenter\Mailbox\ImapMessageContent;
use App\MailCenter\Mailbox\InboundAttachments;
use App\MailCenter\Mailbox\InboxActions;
use App\MailCenter\Mailbox\InboxConversation;
use App\MailCenter\Mailbox\InboxSynchronization;
use App\MailCenter\Mailbox\MessageAction;
use App\MailCenter\Mailbox\MessageDetailReader;
use App\MailCenter\Providers\ProviderAuthorizationFailed;
use App\MailCenter\Transport\CustomMailProbe;
use App\MailCenter\Transport\MailEndpointResolver;
use App\MailCenter\Transport\SmtpSessionFactory;
use App\Models\MailAccount;
use App\Models\MailDelivery;
use App\Models\MailDraft;
use App\Models\MailMessage;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli' || getenv('NEXVARY_MAIL_TRANSPORT_TESTS') !== '1') {
    exit(1);
}

$resolver = new class extends MailEndpointResolver
{
    public function resolve(string $host): string
    {
        return $host === 'clear.fixture.test' ? '127.0.0.2' : '127.0.0.1';
    }
};
$probe = new CustomMailProbe($resolver, new SmtpSessionFactory($resolver));
$settings = [
    'smtp_host' => 'smtp.fixture.test',
    'imap_host' => 'imap.fixture.test',
    'smtp_port' => 465,
    'smtp_password' => 'smtp-fixture',
    'imap_password' => 'imap-fixture',
];
$probe->verify('owner@example.test', $settings);
echo "PASS TLS SMTP AUTH and TLS IMAP LOGIN\n";
$probe->verify('owner@example.test', ['smtp_port' => 587] + $settings);
echo "PASS SMTP STARTTLS and authenticated submission on port 587\n";
foreach ([
    ['smtp_host' => 'wrong.fixture.test'],
    ['smtp_host' => 'clear.fixture.test', 'smtp_port' => 587],
    ['smtp_password' => 'wrong-secret'],
    ['imap_password' => 'wrong-secret'],
] as $invalid) {
    try {
        $probe->verify('owner@example.test', $invalid + $settings);
        throw new RuntimeException('Failed to reject invalid fixture');
    } catch (ProviderAuthorizationFailed) {
    }
}
if (is_file('/tmp/mail-clear-auth')) {
    throw new RuntimeException('SMTP credentials were sent without TLS');
}
echo "PASS hostname, credentials and plaintext SMTP authentication rejected\n";

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$mailbox = new MailAccount(['address' => 'owner@example.test', 'credentials' => $settings]);
$mailbox->enabled = true;
$imap = new ImapMailboxReader($resolver);
$folders = $imap->folders($mailbox);
if ($folders !== [
    ['id' => 'INBOX', 'open' => true, 'children' => null, 'name' => 'INBOX', 'unread' => null, 'hasChildren' => false],
    ['id' => '&ZeVnLIqe-', 'open' => true, 'children' => '&ZeVnLIqe-/', 'name' => '日本語', 'unread' => null, 'hasChildren' => true],
]) {
    throw new RuntimeException('IMAP LIST could not decode the available folder names');
}

echo "PASS read-only IMAP folder listing and modified UTF-7 decoding\n";
$nested = $imap->folders($mailbox, $folders[1]['children']);
$nestedMessages = $imap->folderMessages($mailbox, $nested[0]['id']);
if ($nested[0]['name'] !== '日本語/QA' || count($nestedMessages['messages']) !== 1
    || $nestedMessages['messages'][0]->remoteId !== 'imap:45:77'
    || ! str_contains($imap->raw($mailbox, 'imap:45:77', $nested[0]['id']), 'Nested content')) {
    throw new RuntimeException('Could not read the named IMAP folder and its message');
}
echo "PASS bounded read-only navigation of nested IMAP folders and named folder messages\n";
$imap->createFolder($mailbox, '日本語 QA');
echo "PASS IMAP folder creation uses a quoted UTF-7 mailbox name over verified TLS\n";

$batch = $imap->sync($mailbox);
$messages = $batch->messages;
if (count($messages) !== 1 || $messages[0]->remoteId !== 'imap:31:23'
    || $messages[0]->subject !== 'TLS inbox fixture' || $messages[0]->sender !== 'sender@example.test'
    || $messages[0]->unread || $messages[0]->receivedAt->format(DATE_ATOM) !== '2026-11-12T15:01:10+00:00') {
    throw new RuntimeException('IMAP mailbox data mismatch');
}
echo "PASS real loopback IMAP EXAMINE, UIDVALIDITY, FETCH literal, sender, subject, timestamp and read state\n";

$mailbox->provider = 'custom';
$inboundFiles = new InboundAttachments(new AccountAccess, $imap);
$reader = new MessageDetailReader(new AccountAccess, $imap, $inboundFiles);
$detail = $reader->read($mailbox, $messages[0]->remoteId);
if ($detail['body'] !== "Fixture body ✓\r\n" || $detail['headers'][0] !== ['name' => 'From', 'value' => 'sender@example.test']) {
    throw new RuntimeException('IMAP body or header mismatch');
}
$fileDetail = $detail['attachments'][0] ?? null;
if ($fileDetail === null || $fileDetail['name'] !== 'loopback.txt' || isset($fileDetail['contents'])) {
    throw new RuntimeException('IMAP attachment list leaked bytes or contains invalid metadata');
}
$file = $inboundFiles->download($mailbox, $messages[0]->remoteId, $fileDetail['key']);
if (($file['contents'] ?? null) !== 'IMAP attachment fixture' || $file['extension'] !== 'txt') {
    throw new RuntimeException('IMAP attachment download was not the matching MIME part');
}
echo "PASS IMAP attachment metadata and on-demand TLS download\n";

foreach (['imap:32:23', 'imap:31:24', "imap:31:23\r\n"] as $id) {
    try {
        $reader->read($mailbox, $id);
        throw new RuntimeException('Invalid or vanished IMAP message accepted');
    } catch (ProviderAuthorizationFailed) {
    }
}
echo "PASS IMAP read-only UID body and headers, invalid identifiers and missing messages rejected\n";

foreach ([
    "Content-Type: text/html\r\n\r\n<img src=https://remote.example.test/pixel>",
    "Content-Disposition: attachment\r\n\r\nattachment",
    "Content-Type: multipart/mixed; boundary=fixture\r\n\r\n--fixture",
    "Content-Type: text/plain\r\nContent-Type: text/html\r\n\r\nduplicate",
    "Subject: Large message\r\n\r\n".str_repeat('x', ImapMessageContent::LIMIT),
] as $content) {
    if (ImapMessageContent::read($content)['body'] !== null) {
        throw new RuntimeException('Unsupported or partial MIME exposed as a plain-text body');
    }
}
echo "PASS IMAP image-only HTML, attachment bodies, malformed MIME and truncated content omitted\n";

if ($batch->imapCursor !== ['validity' => '31', 'last' => 23]) {
    throw new RuntimeException('IMAP initial cursor mismatch');
}
$mailbox->imap_sync_cursor = $batch->imapCursor;
file_put_contents('/tmp/mail-imap-burst', 'new messages');
$batch = $imap->sync($mailbox);
if (! $batch->hasMore || $batch->imapCursor !== ['validity' => '31', 'last' => 29]
    || array_column($batch->messages, 'remoteId') !== ['imap:31:24', 'imap:31:25', 'imap:31:27', 'imap:31:28', 'imap:31:29']) {
    throw new RuntimeException('IMAP first incremental batch missed or repeated UIDs');
}
$mailbox->imap_sync_cursor = $batch->imapCursor;
$batch = $imap->sync($mailbox);
if ($batch->hasMore || $batch->imapCursor !== ['validity' => '31', 'last' => 30]
    || array_column($batch->messages, 'remoteId') !== ['imap:31:30']) {
    throw new RuntimeException('IMAP follow-up batch missed or repeated UIDs');
}
$mailbox->imap_sync_cursor = $batch->imapCursor;
$batch = $imap->sync($mailbox);
if ($batch->messages !== [] || $batch->hasMore) {
    throw new RuntimeException('IMAP reimported completed messages');
}
echo "PASS IMAP incremental UID batches, skipped gaps and a no-op after catching up\n";

config(['cache.default' => 'array', 'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
DB::purge('sqlite');
if (Artisan::call('migrate', ['--force' => true]) !== 0
    || Artisan::call('migrate', ['--path' => MailSchema::MIGRATIONS, '--force' => true]) !== 0) {
    throw new RuntimeException('Could not create the SQLite transport fixture');
}
$owner = User::query()->create([
    'name' => 'SMTP fixture owner',
    'email' => 'admin@example.test',
    'password' => 'isolated-fixture-password',
    'role' => 'owner',
    'is_admin' => true,
]);
$mailbox->user_id = $owner->id;
$mailbox->provider = 'custom';
$mailbox->remote_id_hash = hash('sha256', 'smtp-loopback');
$mailbox->smtp_verified_at = now();
$mailbox->save();
$app->instance(MailEndpointResolver::class, $resolver);
$mailbox->imap_sync_cursor = ['validity' => '31', 'last' => 23];
$mailbox->save();
$session = $app->make('session')->driver('array');
$app->make('redirect')->setSession($session);
$inbox = new InboxController;
$syncRequest = Request::create('/');
$syncRequest->setUserResolver(fn () => $owner);
$synchronization = $app->make(InboxSynchronization::class);
foreach ([29 => 'more', 30 => 'succeeded'] as $cursor => $status) {
    $inbox->sync($syncRequest, $synchronization, $mailbox->id);
    if ($session->get('mail.inbox.result') !== $status || $mailbox->refresh()->imap_sync_cursor['last'] !== $cursor) {
        throw new RuntimeException('IMAP cursor was not saved with its message batch');
    }
}
$inbox->sync($syncRequest, $synchronization, $mailbox->id);
if (MailMessage::query()->where('mail_account_id', $mailbox->id)->count() !== 6) {
    throw new RuntimeException('IMAP synchronized cache did not contain exactly the six new messages');
}
echo "PASS IMAP controller persists the encrypted cursor and deduplicates imported messages\n";

$root = MailMessage::query()->where('mail_account_id', $mailbox->id)
    ->where('remote_id_hash', hash('sha256', 'imap:31:24'))->sole();
$related = $app->make(InboxConversation::class)->relatedTo($root);
if ($related->count() !== 1 || $related->sole()->subject !== 'Incremental 25'
    || $root->thread_key !== hash('sha256', 'imap:fixture-24@thread.example.test')) {
    throw new RuntimeException('IMAP conversation did not retain the correct root');
}
echo "PASS IMAP threading groups a folded References header with its imported parent\n";

$actions = $app->make(InboxActions::class);
foreach ([MessageAction::MarkRead, MessageAction::Star, MessageAction::MarkUnread, MessageAction::Unstar] as $action) {
    if ($actions->apply($mailbox->refresh(), $root, $action) !== 'succeeded') {
        throw new RuntimeException('IMAP flag change was not confirmed');
    }
    foreach ($action->flags() as $field => $value) {
        if ($root->refresh()->{$field} !== $value) {
            throw new RuntimeException('IMAP flag change was not saved after confirmation');
        }
    }
}
touch('/tmp/mail-imap-seen-24');
touch('/tmp/mail-imap-flagged-24');
$inbox->sync($syncRequest, $synchronization, $mailbox->id);
if ($root->refresh()->unread || ! $root->starred || $mailbox->refresh()->imap_sync_cursor['last'] !== 30) {
    throw new RuntimeException('IMAP sync did not reconcile changed flags without advancing the UID cursor');
}
try {
    $imap->setFlag($mailbox, 'imap:30:24', MessageAction::Star);
    throw new RuntimeException('IMAP attempted to update a UID from an old UIDVALIDITY');
} catch (ProviderAuthorizationFailed) {
    // UIDVALIDITY is checked before any flag update.
}
echo "PASS IMAP writes read and star flags over verified TLS, confirms them, and reconciles external flag changes\n";

$dns = new class($owner->id) extends DnsLookup
{
    public bool $published = false;

    public function __construct(private readonly int $owner) {}

    public function records(string $host, int $type): ?array
    {
        if ($host !== '_nexvary-mail.example.test' || $type !== DNS_TXT) {
            throw new RuntimeException('Unexpected DNS fixture lookup');
        }

        return $this->published
            ? [['txt' => 'nexvary-mail-verification='.hash_hmac('sha256', "domain:v1:{$this->owner}:example.test", (string) config('app.key'))]]
            : [];
    }
};
$app->instance(DnsLookup::class, $dns);

$draft = new MailDraft;
$draft->user_id = $owner->id;
$draft->save();
$delivery = MailDelivery::query()->create([
    'mail_account_id' => $mailbox->id,
    'draft_id' => $draft->id,
    'message' => [
        'from' => $mailbox->address,
        'name' => 'Fixture Sender',
        'replyTo' => 'reply@example.test',
        'to' => ['visible@example.test'],
        'cc' => ['copy@example.test'],
        'bcc' => ['blind@example.test'],
        'subject' => 'TLS delivery fixture',
        'body' => 'Plain text email',
        'attachments' => [['name' => 'notes.txt', 'contentType' => 'text/plain', 'contentBytes' => base64_encode('Fixture attachment')]],
    ],
    'state' => 'queued',
    'dispatch_at' => now(),
]);
$dispatch = $app->make(DispatchOutbox::class);
$dispatch();
if ($delivery->refresh()->state !== 'failed' || is_file('/tmp/mail-smtp-accepted')) {
    throw new RuntimeException('SMTP delivery was not blocked when TXT proof was missing');
}
echo "PASS SMTP dispatch blocked by missing DNS ownership proof\n";

$dns->published = true;
foreach ([465, 587] as $index => $port) {
    $mailbox->update(['credentials' => ['smtp_port' => $port] + $settings]);
    $message = $delivery->message;
    if ($port === 587) {
        $message['htmlBody'] = '<p><strong>Safe mail</strong></p>';
        $message['replyContext'] = [
            'messageId' => 'fixture-child@thread.example.test',
            'references' => ['fixture-root@thread.example.test', 'fixture-child@thread.example.test'],
        ];
    }
    $delivery->update(['state' => 'queued', 'message' => $message]);
    $dispatch();
    $dispatch();
    if ($delivery->refresh()->state !== 'accepted' || @file_get_contents('/tmp/mail-smtp-accepted') !== str_repeat("accepted\n", $index + 1)) {
        throw new RuntimeException('SMTP acceptance or single SMTP transaction mismatch');
    }
}
echo "PASS real SMTP dispatch on ports 465 and 587, explicit envelope recipients, private Bcc, Reply-To, plain and formatted bodies, reply references, and MIME attachment\n";
