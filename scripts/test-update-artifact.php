<?php

declare(strict_types=1);

// Exercise the exact downloadable ZIP against a disposable split-root cPanel tree.
require __DIR__.'/../vendor/autoload.php';

use App\Support\CpanelReleaseInstaller;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

[$script, $archive, $cpanel, $previousVersion] = $argv + [null, null, null, null];
if (! $archive || ! $cpanel) {
    throw new RuntimeException('Usage: php scripts/test-update-artifact.php update.zip cpanel.zip [previous-version]');
}
$root = sys_get_temp_dir().'/nexvary-artifact-'.bin2hex(random_bytes(6));
mkdir($root, 0700);
try {
    $zip = new ZipArchive;
    if ($zip->open($cpanel) !== true) {
        throw new RuntimeException('Missing baseline cPanel ZIP');
    }
    $zip->extractTo($root);
    $zip->close();
    $app = $root.'/nexvary_app';
    $web = $root.'/public_html';
    if ($previousVersion !== null) {
        if (! preg_match('/^\d+\.\d+\.\d+$/D', $previousVersion)) {
            throw new RuntimeException('Invalid previous version marker');
        }
        file_put_contents($app.'/NEXVARY-RELEASE.json', json_encode(['version' => $previousVersion], JSON_THROW_ON_ERROR));
    }
    $db = $app.'/database/database.sqlite';
    touch($db);
    file_put_contents($app.'/.env', 'APP_KEY=base64:'.base64_encode(random_bytes(32))."\nAPP_ENV=testing\nAPP_DEBUG=false\nAPP_URL=https://nexvary.com\nDB_CONNECTION=sqlite\nDB_DATABASE=$db\nSESSION_DRIVER=file\nCACHE_STORE=array\nQUEUE_CONNECTION=sync\n");
    $run = static function (array $command) use ($app): void {
        $p = new Process(array_merge([PHP_BINARY], $command), $app, ['APP_ENV' => 'testing', 'DB_DATABASE' => $app.'/database/database.sqlite']);
        $p->setTimeout(120);
        $p->mustRun();
    };
    $run([$app.'/artisan', 'migrate', '--force']);
    $protected = array_map(fn ($path) => hash_file('sha256', $path), [$db, $app.'/.env', $web.'/index.php']);
    $zip->open($archive);
    $manifest = json_decode($zip->getFromName('NEXVARY-UPDATE.json'), true, flags: JSON_THROW_ON_ERROR);
    $zip->close();
    $health = static function () use ($run, $app): void {
        $run([$app.'/artisan', 'config:cache']);
        $run([$app.'/artisan', 'route:cache']);
        $run([$app.'/artisan', 'view:cache']);
        $run(['-r', <<<'PROBE'
require $argv[1].'/vendor/autoload.php';
$app=require $argv[1].'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$app->make('db')->connection()->getPdo();
Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance::except(['*']);
$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);
foreach(['/', '/?lang=ar', '/services', '/research', '/research?lang=ar', '/sitemap.xml', '/robots.txt'] as $url) {
 $request=Illuminate\Http\Request::create('https://nexvary.com'.$url,'GET');
 $response=$kernel->handle($request);
 if($response->getStatusCode()!==200) {fwrite(STDERR,"Failed $url: ".$response->getStatusCode()); exit(1);}
 if($url==='/research' && ! str_contains($response->getContent(), 'nc-research-photo-aviation')) exit(3);
 if($url==='/research?lang=ar' && ! str_contains($response->getContent(), 'dir="rtl"')) exit(4);
 if(in_array($url,['/','/?lang=ar','/services']) && preg_match_all('/<title>.*?<\/title>/is',$response->getContent())!==1) exit(2);
 $kernel->terminate($request,$response);
}
$response=$kernel->handle(Illuminate\Http\Request::create('https://nexvary.com/orcid','HEAD'));
if($response->getStatusCode()!==301 || $response->headers->get('Location')!=='https://orcid.org/0009-0004-6718-2360') exit(5);
if(!$app->make('router')->has('admin.redirects.index') || !Illuminate\Support\Facades\Schema::hasTable('content_blocks')) exit(6);
PROBE, $app]);
    };
    $installer = new CpanelReleaseInstaller($app, $web, $app.'/storage/app/updates', $health);
    $installer->install($archive, ['sha256' => hash_file('sha256', $archive), 'available_version' => $manifest['version'], 'commit' => $manifest['commit']]);
    if ($installer->version() !== $manifest['version']) {
        throw new RuntimeException('Version not installed');
    }
    if ($previousVersion !== null) {
        if (! hash_equals($protected[0], hash_file('sha256', $db))) {
            throw new RuntimeException('Code installation changed the baseline database');
        }
        $migrationPath = 'app/MailCenter/Database/Migrations';
        $checkSchema = static function (bool $expected) use ($app, $run): void {
            $run(['-r', <<<'SCHEMA'
require $argv[1].'/vendor/autoload.php';
$app = require $argv[1].'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$expected = $argv[2] === 'present';
foreach (['mail_accounts', 'mail_drafts', 'mail_identities', 'mail_messages', 'mail_deliveries', 'mail_attachments', 'mail_library_items', 'mail_account_preferences'] as $name) {
    if (Illuminate\Support\Facades\Schema::hasTable($name) !== $expected) {
        exit(1);
    }
}
if (Illuminate\Support\Facades\Schema::hasColumn('mail_messages', 'remote_id') !== $expected
    || Illuminate\Support\Facades\Schema::hasColumn('mail_drafts', 'recipient_groups') !== $expected
    || Illuminate\Support\Facades\Schema::hasColumn('mail_drafts', 'body_format') !== $expected
    || Illuminate\Support\Facades\Schema::hasColumn('mail_drafts', 'reply_context') !== $expected
    || Illuminate\Support\Facades\Schema::hasColumn('mail_messages', 'starred') !== $expected
    || Illuminate\Support\Facades\Schema::hasColumn('mail_accounts', 'mailbox_revision') !== $expected
    || Illuminate\Support\Facades\Schema::hasColumn('mail_accounts', 'smtp_verified_at') !== $expected
    || Illuminate\Support\Facades\Schema::hasColumn('mail_accounts', 'imap_sync_cursor') !== $expected
    || Illuminate\Support\Facades\Schema::hasColumn('mail_accounts', 'last_synced_at') !== $expected
    || Illuminate\Support\Facades\Schema::hasColumn('mail_accounts', 'sync_failed') !== $expected
    || Illuminate\Support\Facades\Schema::hasColumn('mail_accounts', 'graph_inbox_cursor') !== $expected
    || Illuminate\Support\Facades\Schema::hasColumn('mail_accounts', 'gmail_inbox_cursor') !== $expected
    || Illuminate\Support\Facades\Schema::hasColumn('mail_messages', 'thread_key') !== $expected) {
    exit(2);
}
SCHEMA, $app, $expected ? 'present' : 'absent']);
        };
        $checkSchema(false);
        $run([$app.'/artisan', 'migrate', '--path='.$migrationPath, '--isolated', '--force']);
        $checkSchema(true);
        $protected[0] = hash_file('sha256', $db);
    }

    $rollback = $installer->rollback();
    if ($previousVersion !== null && $rollback['installed_version'] !== $previousVersion) {
        throw new RuntimeException('Previous release marker was not restored');
    }
    foreach ([$db, $app.'/.env', $web.'/index.php'] as $i => $path) {
        if (! hash_equals($protected[$i], hash_file('sha256', $path))) {
            throw new RuntimeException('Protected input changed');
        }
    }
    if (is_file($app.'/storage/framework/down')) {
        throw new RuntimeException('Maintenance not removed');
    }
    if ($previousVersion !== null) {
        $checkSchema(true);
        echo "PASS: upgraded from $previousVersion, activated Mail Center separately, and restored $previousVersion with mail tables retained.\n";
    }
    echo "PASS: actual update ZIP installed, fresh-process bilingual pages/robots/sitemap verified, rollback completed, protected inputs unchanged.\n";
} finally {
    (new Filesystem)->deleteDirectory($root);
}
