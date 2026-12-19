<?php

declare(strict_types=1);

// Exercise the exact downloadable ZIP against a disposable split-root cPanel tree.
require __DIR__.'/../vendor/autoload.php';

use App\Support\CpanelReleaseInstaller;
use App\Support\FullBackup;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

[$script, $archive, $cpanel] = $argv + [null, null, null];
if (! $archive || ! $cpanel) {
    throw new RuntimeException('Usage: php scripts/test-update-artifact.php update.zip cpanel.zip');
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
    $application = require $app.'/bootstrap/app.php';
    $application->make(Kernel::class)->bootstrap();
    $key = $root.'/test-backup.key';
    file_put_contents($key, random_bytes(48));
    chmod($key, 0600);
    config(['backup.key_file' => $key, 'backup.public_root' => $web, 'database.default' => 'sqlite',
        'database.connections.sqlite.database' => $db, 'backup.uapi' => null]);
    $full = new FullBackup;
    $installer = new CpanelReleaseInstaller($app, $web, $app.'/storage/app/updates', $health, random_bytes(48), [], $full);
    $installer->install($archive, ['sha256' => hash_file('sha256', $archive), 'available_version' => $manifest['version'], 'commit' => $manifest['commit']]);
    if ($installer->version() !== $manifest['version']) {
        throw new RuntimeException('Version not installed');
    }
    if (count($full->rows()) !== 1 || count($installer->backups('list')) !== 1) {
        throw new RuntimeException('Required snapshot missing');
    }
    $installer->rollback();
    if (glob($app.'/storage/app/updates/restore-*') || glob($app.'/storage/app/updates/stage-*')) {
        throw new RuntimeException('Temporary installation files remain');
    }
    foreach ([$db, $app.'/.env', $web.'/index.php'] as $i => $path) {
        if (! hash_equals($protected[$i], hash_file('sha256', $path))) {
            throw new RuntimeException('Protected input changed');
        }
    }
    if (is_file($app.'/storage/framework/down')) {
        throw new RuntimeException('Maintenance not removed');
    }
    echo "PASS: actual update ZIP installed, fresh-process bilingual pages/robots/sitemap verified, rollback completed, protected inputs unchanged.\n";
} finally {
    (new Filesystem)->deleteDirectory($root);
}
