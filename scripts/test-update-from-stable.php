<?php

declare(strict_types=1);

// Runs the historical installer class, not the replacement installer, against a real old schema.
require __DIR__.'/../vendor/autoload.php';

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

[$script, $archive, $baseline] = $argv + [null, null, null];
if (! $archive || ! $baseline) {
    throw new RuntimeException('Provide update ZIP and historical corporate cPanel ZIP.');
}
$archive = realpath($archive);
$baseline = realpath($baseline);
$root = sys_get_temp_dir().'/nx-stable-upgrade-'.bin2hex(random_bytes(6));
mkdir($root, 0700);
try {
    $zip = new ZipArchive;
    $zip->open($baseline);
    $zip->extractTo($root);
    $zip->close();
    $app = $root.'/nexvary_app';
    $web = $root.'/public_html';
    $database = $app.'/database/database.sqlite';
    touch($database);
    $environment = ['APP_ENV' => 'testing', 'APP_URL' => 'https://nexvary.com', 'DB_CONNECTION' => getenv('DB_CONNECTION') ?: 'sqlite', 'DB_DATABASE' => (getenv('DB_CONNECTION') === 'mysql' ? getenv('DB_DATABASE') : $database)];
    $lines = ['APP_KEY=base64:'.base64_encode(random_bytes(32)), 'APP_ENV=testing', 'APP_DEBUG=false', 'APP_URL=https://nexvary.com', 'SESSION_DRIVER=file', 'CACHE_STORE=array', 'QUEUE_CONNECTION=sync'];
    foreach ($environment as $key => $value) {
        $lines[] = $key.'='.$value;
    }
    foreach (['DB_HOST', 'DB_PORT', 'DB_USERNAME', 'DB_PASSWORD'] as $key) {
        if (getenv($key) !== false) {
            $lines[] = $key.'='.getenv($key);
        }
    }
    file_put_contents($app.'/.env', implode("\n", $lines)."\n");
    // The runner loads the old vendor and old installer before the code is replaced.
    $runner = <<<'RUNNER'
<?php
require $argv[1].'/vendor/autoload.php';
$appRoot=$argv[1]; $web=$argv[2]; $archive=$argv[3];
$run=static function(array $args) use($appRoot) { $p=new Symfony\Component\Process\Process(array_merge([PHP_BINARY],$args),$appRoot);$p->setTimeout(180);$p->mustRun();return $p->getOutput(); };
$run([$appRoot.'/artisan','migrate','--force']);
$probe= <<<'PROBE'
require $argv[1].'/vendor/autoload.php';$app=require $argv[1].'/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$db=$app->make('db')->connection();
if($argv[2]==='seed'){$db->statement('CREATE TABLE upgrade_customer_guard (id INTEGER PRIMARY KEY, value VARCHAR(100))');$db->table('upgrade_customer_guard')->insert(['id'=>1,'value'=>'permanent-customer-value']);}
if($db->table('upgrade_customer_guard')->value('value')!=='permanent-customer-value')exit(10);
if($argv[2]==='new') { if($app->make(App\Support\CorporateToolsBootstrap::class)->state()!=='ready')exit(11); }
Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance::except(['*']);
$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);$req=Illuminate\Http\Request::create('https://nexvary.com/');$resp=$kernel->handle($req);if($resp->getStatusCode()!==200)exit(12);$kernel->terminate($req,$resp);
PROBE;
$run(['-r',$probe,$appRoot,'seed']);
$protected=[hash_file('sha256',$appRoot.'/.env'),hash_file('sha256',$web.'/index.php')];
$health=static function() use($run,$appRoot,$probe){foreach(['config:clear','route:clear','view:clear','config:cache','route:cache','view:cache'] as $cmd)$run([$appRoot.'/artisan',$cmd]);$run(['-r',$probe,$appRoot,'check']);};
$z=new ZipArchive;$z->open($archive);$m=json_decode($z->getFromName('NEXVARY-UPDATE.json'),true,flags:JSON_THROW_ON_ERROR);$z->close();
$installer=new App\Support\CpanelReleaseInstaller($appRoot,$web,$appRoot.'/storage/app/updates',$health);
$installer->install($archive,['sha256'=>hash_file('sha256',$archive),'available_version'=>$m['version'],'commit'=>$m['commit']]);
$run(['-r',$probe,$appRoot,'check']);
$run([$appRoot.'/artisan','site-tools:initialize']);
$run(['-r',$probe,$appRoot,'new']);
$backups=glob($appRoot.'/storage/app/updates/schema-*/state.json');if(count($backups)!==1)throw new RuntimeException('Missing database backup');
$state=json_decode(file_get_contents($backups[0]),true,flags:JSON_THROW_ON_ERROR);if($state['state']!=='ready')throw new RuntimeException('Incomplete initialization');
$backup=dirname($backups[0]).'/'.($state['driver']==='sqlite'?'database.sqlite':'database.sql');
if(hash_file('sha256',$backup)!==$state['backup_sha256'])throw new RuntimeException('Invalid backup digest');
if($state['driver']==='sqlite'){$pdo=new PDO('sqlite:'.$backup);if($pdo->query('SELECT value FROM upgrade_customer_guard')->fetchColumn()!=='permanent-customer-value')throw new RuntimeException('Backup did not preserve customer');}
else {if(!str_contains(file_get_contents($backup),'permanent-customer-value'))throw new RuntimeException('Customer data absent from SQL backup');}
$run([$appRoot.'/artisan','site-tools:initialize']);if(count(glob($appRoot.'/storage/app/updates/schema-*/state.json'))!==1)throw new RuntimeException('Initialization is not idempotent');
$installer->rollback();$run(['-r',$probe,$appRoot,'check']);
if($protected!==[hash_file('sha256',$appRoot.'/.env'),hash_file('sha256',$web.'/index.php')])throw new RuntimeException('Protected configuration changed');
if(is_file($appRoot.'/storage/framework/down'))throw new RuntimeException('Maintenance remained enabled');
echo "PASS: historical v1.0.704 installer, old customer schema, protected backup, module initialization, idempotence and code rollback preserve customer/configuration.\n";
RUNNER;
    file_put_contents($root.'/runner.php', $runner);
    $process = new Process([PHP_BINARY, $root.'/runner.php', $app, $web, $archive], $root, $environment);
    $process->setTimeout(420);
    $process->mustRun();
    echo $process->getOutput();
} finally {
    (new Filesystem)->deleteDirectory($root);
}
