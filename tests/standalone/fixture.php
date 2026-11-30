<?php

declare(strict_types=1);

use App\Models\MailAccount;
use App\Models\MailDelivery;
use App\Models\MailDraft;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

$root = realpath('/srv/nexvary-mail/current');
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('staging') || ! str_starts_with(config('app.url'), 'https://localhost:')) {
    throw new RuntimeException('Use the isolated loopback fixture.');
}

$user = User::query()->create([
    'name' => 'Standalone lab owner',
    'email' => 'fixture-owner@example.test',
    'password' => 'fixture-only-password',
    'email_verified_at' => now(),
    'role' => 'owner',
    'is_admin' => true,
]);
$user->forceFill([
    'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
    'two_factor_recovery_codes' => encrypt(json_encode(['synthetic-browser-recovery', 'synthetic-mobile-recovery'], JSON_THROW_ON_ERROR)),
    'two_factor_confirmed_at' => now(),
])->save();

$mailbox = MailAccount::query()->create([
    'user_id' => $user->id,
    'provider' => 'google',
    'address' => 'fixture-mailbox@example.test',
    'remote_id_hash' => hash('sha256', 'fixture-mailbox'),
    'credentials' => ['access_token' => 'synthetic-provider-token'],
]);
$draft = MailDraft::query()->forceCreate([
    'user_id' => $user->id,
    'subject' => 'Standalone synthetic draft',
    'body' => 'Standalone synthetic body',
]);
$draft->attachments()->create([
    'name' => 'fixture.txt',
    'media_type' => 'text/plain',
    'size' => strlen('synthetic-mail-data'),
    'contents' => 'synthetic-mail-data',
]);
$scheduled = MailDraft::query()->forceCreate(['user_id' => $user->id, 'subject' => 'Standalone scheduled fixture']);
foreach (['accepted' => $draft, 'queued' => $scheduled] as $state => $deliveryDraft) {
    MailDelivery::query()->create([
        'mail_account_id' => $mailbox->id,
        'draft_id' => $deliveryDraft->id,
        'message' => ['subject' => 'Standalone synthetic delivery', 'from' => $mailbox->address],
        'state' => $state,
        'attempts' => $state === 'accepted' ? 1 : 0,
        'dispatch_at' => $state === 'accepted' ? now()->subDay() : now()->addDays(7),
    ]);
}
