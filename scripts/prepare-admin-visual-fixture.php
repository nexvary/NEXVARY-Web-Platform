<?php

// Explicitly opted-in, loopback-only CLI fixture. Never packaged or web-routable.
declare(strict_types=1);
use App\Models\MailAccount;
use App\Models\MailIdentity;
use App\Models\MailMessage;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli' || getenv('NEXVARY_VISUAL_TESTS') !== '1') {
    exit(1);
}
require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! in_array(parse_url(config('app.url'), PHP_URL_HOST), ['localhost', '127.0.0.1'], true)) {
    exit(1);
}
foreach (['desktop', 'android15', 'firefox', 'iphone-safari'] as $project) {
    foreach (['visual-', 'mail-visual-', 'mail-nav-', 'mail-preview-', 'mail-format-', 'mail-disconnect-', 'mail-folder-', 'mail-template-', 'mail-correspondence-'] as $prefix) {
        $user = User::query()->updateOrCreate(['email' => $prefix.$project.'@example.test'], [
            'name' => 'Visual QA Owner', 'password' => 'visual-fixture-only-password',
            'email_verified_at' => now(), 'is_admin' => true, 'role' => 'owner',
        ]);
        if (in_array($prefix, ['mail-nav-', 'mail-preview-', 'mail-format-', 'mail-disconnect-', 'mail-folder-', 'mail-correspondence-'], true)) {
            $mailbox = MailAccount::query()->updateOrCreate([
                'user_id' => $user->id, 'provider' => 'google', 'remote_id_hash' => hash('sha256', 'visual-mailbox'),
            ], [
                'address' => $user->email, 'credentials' => [], 'access_expires_at' => null,
            ]);
            $mailbox->enabled = true;
            $mailbox->save();
            if (in_array($prefix, ['mail-preview-', 'mail-format-'], true)) {
                MailIdentity::query()->firstOrCreate(['mail_account_id' => $mailbox->id], [
                    'label' => 'Visual sender', 'locale' => 'en', 'active' => true,
                ]);
            }
            DB::table('mail_account_preferences')->where('user_id', $user->id)->delete();
            MailMessage::query()->updateOrCreate([
                'mail_account_id' => $mailbox->id, 'remote_id_hash' => hash('sha256', 'visual-message'),
            ], [
                'subject' => 'Isolated inbox message', 'sender' => 'sender@example.test',
                'snippet' => '<img src="https://example.test/blocked-pixel">', 'received_at' => now(), 'unread' => true,
                'thread_key' => hash('sha256', 'visual-conversation'),
            ]);
            if (in_array($prefix, ['mail-nav-', 'mail-folder-'], true)) {
                MailMessage::query()->updateOrCreate([
                    'mail_account_id' => $mailbox->id, 'remote_id_hash' => hash('sha256', 'visual-reply'),
                ], [
                    'subject' => 'Isolated related reply', 'sender' => 'reply@example.test', 'snippet' => '',
                    'received_at' => now()->subHour(), 'unread' => false, 'starred' => true, 'thread_key' => hash('sha256', 'visual-conversation'),
                ]);
            }
        }
    }
}

if (getenv('NEXVARY_VISUAL_MAIL_PROVIDER') === '1') {
    foreach (['desktop', 'android15', 'firefox', 'iphone-safari'] as $project) {
        $owner = User::query()->updateOrCreate(['email' => 'mail-daily-'.$project.'@example.test'], [
            'name' => 'Visual QA Owner', 'password' => 'visual-fixture-only-password',
            'email_verified_at' => now(), 'is_admin' => true, 'role' => 'owner',
        ]);
        $mailbox = MailAccount::query()->updateOrCreate([
            'user_id' => $owner->id, 'provider' => 'google', 'remote_id_hash' => hash('sha256', 'visual-daily'),
        ], [
            'address' => $owner->email, 'credentials' => ['access_token' => 'visual-daily-'.bin2hex(random_bytes(16))],
            'access_expires_at' => now()->addHour(),
        ]);
        $mailbox->enabled = true;
        $mailbox->gmail_inbox_cursor = null;
        $mailbox->save();
        MailMessage::query()->where('mail_account_id', $mailbox->id)->delete();
        MailIdentity::query()->firstOrCreate(['mail_account_id' => $mailbox->id], [
            'label' => 'Daily visual sender', 'locale' => 'en', 'active' => true,
        ]);
    }
}
