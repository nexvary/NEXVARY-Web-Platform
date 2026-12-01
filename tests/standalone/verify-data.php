<?php

declare(strict_types=1);

use App\Models\MailAccount;
use App\Models\MailAttachment;
use App\Models\MailDelivery;
use App\Models\MailDraft;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$root = realpath(getenv('NEXVARY_LAB_RELEASE') ?: '/srv/nexvary-mail/current');
if ($root === false || ! str_starts_with($root, '/srv/nexvary-mail/releases/')) {
    throw new RuntimeException('The release must belong to the isolated fixture.');
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('staging') || ! str_starts_with(config('app.url'), 'https://localhost:')) {
    throw new RuntimeException('Use the isolated loopback fixture.');
}

if (($database = getenv('NEXVARY_LAB_RESTORE')) !== false) {
    config(['database.connections.mail-standalone.database' => $database]);
    DB::purge('mail-standalone');
}

if (DB::selectOne('PRAGMA integrity_check')->integrity_check !== 'ok'
    || MailAccount::query()->sole()->credentials['access_token'] !== 'synthetic-provider-token'
    || MailDraft::query()->has('attachments')->sole()->body !== 'Standalone synthetic body'
    || MailAttachment::query()->sole()->contents !== 'synthetic-mail-data'
    || MailDelivery::query()->pluck('attempts', 'state')->sortKeys()->all() !== ['accepted' => 1, 'queued' => 0]
    || ! MailDelivery::query()->where('state', 'queued')->sole()->dispatch_at->isFuture()) {
    throw new RuntimeException('Mail Center fixture state differs from the original data.');
}

if (($expectUpdated = getenv('NEXVARY_LAB_UPDATED_SCHEMA')) !== false) {
    $updated = $expectUpdated === '1';
    if (Schema::hasTable('mail_confidential_domains') !== $updated) {
        throw new RuntimeException('Unexpected custom reader domain schema.');
    }
    foreach (['mail_accounts' => 'mail_brand', 'mail_identities' => 'sender_alias', 'mail_confidential_messages' => 'notice_key'] as $table => $column) {
        if (Schema::hasColumn($table, $column) !== $updated) {
            throw new RuntimeException('Unexpected standalone schema revision.');
        }
    }
}

echo "SQLite integrity, encrypted account, draft, attachment and delivery states verified.\n";
