<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

$root = $argv[1] ?? '';
if (getenv('WHITE_LABEL_QA') !== '1' || ! str_ends_with($root, '/white-label-runtime/site_app')) {
    throw new RuntimeException('Disposable independent runtime required.');
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$archive = getcwd().'/WhiteLabel-Code-Update.zip';
$descriptorPath = getcwd().'/WhiteLabel-Code-Update.unsigned.json';
$signaturePath = dirname($root).'/qa-update.sig';
$release = json_decode(file_get_contents($descriptorPath), true, flags: JSON_THROW_ON_ERROR);
$zip = new ZipArchive;
if ($zip->open($archive) !== true) {
    throw new RuntimeException('QA update archive unavailable.');
}
$manifest = json_decode($zip->getFromName('PLATFORM-UPDATE.json'), true, flags: JSON_THROW_ON_ERROR);
$probe = 'site_app/app/WhiteLabelUpgradeProbe.php';
$payload = '<?php // Disposable signed-update regression probe.';
$manifest['entries'][$probe] = hash('sha256', $payload);
$zip->addFromString($probe, $payload);
$zip->addFromString('PLATFORM-UPDATE.json', json_encode($manifest, JSON_THROW_ON_ERROR));
$zip->close();
$release['sha256'] = hash_file('sha256', $archive);
$raw = json_encode($release, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)."\n";
file_put_contents($descriptorPath, $raw);
$keypair = sodium_crypto_sign_keypair();
$public = base64_encode(sodium_crypto_sign_publickey($keypair));
$secret = sodium_crypto_sign_secretkey($keypair);
file_put_contents($signaturePath, base64_encode(sodium_crypto_sign_detached($raw, $secret)));
sodium_memzero($secret);
$environment = file_get_contents($root.'/.env')."\nWHITE_LABEL_RELEASE_PUBLIC_KEY=".$public."\n";
file_put_contents($root.'/.env', $environment);
$before = [];
foreach (['users', 'site_settings', 'contact_requests'] as $table) {
    $before[$table] = DB::table($table)->orderBy('id')->get()->toJson();
}
$run = static function (array $arguments) use ($root): void {
    $process = new Process([PHP_BINARY, $root.'/artisan', ...$arguments], $root);
    $process->setTimeout(120);
    if ($process->run() !== 0) {
        throw new RuntimeException('Independent update QA command failed: '.$process->getOutput().$process->getErrorOutput());
    }
};
$run(['white-label:update', $archive, $descriptorPath, $signaturePath]);
if (! is_file($root.'/app/WhiteLabelUpgradeProbe.php') || ! is_file($root.'/PLATFORM-RELEASE.json') || file_get_contents($root.'/.env') !== $environment) {
    throw new RuntimeException('Signed update did not preserve the expected application and environment state.');
}
$run(['white-label:update', '--rollback']);
if (is_file($root.'/app/WhiteLabelUpgradeProbe.php') || file_get_contents($root.'/.env') !== $environment) {
    throw new RuntimeException('Rollback failed to restore code while preserving configuration.');
}
foreach ($before as $table => $rows) {
    if (DB::table($table)->orderBy('id')->get()->toJson() !== $rows) {
        throw new RuntimeException('Customer table changed during code-only update/rollback: '.$table);
    }
}
unlink($signaturePath);
echo "PASS: signed code update, new-code health, protected code rollback, environment and customer-table preservation.\n";
