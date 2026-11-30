<?php

declare(strict_types=1);

use App\Models\MailAccount;
use App\Models\MailAttachment;
use App\Models\MailDelivery;
use App\Models\MailDraft;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

$root = realpath('/srv/nexvary-mail/current');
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

echo "SQLite integrity, encrypted account, draft, attachment and delivery states verified.\n";
