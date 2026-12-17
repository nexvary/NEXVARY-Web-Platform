<?php

use App\Support\PersonalRelease;

// Run on a trusted build machine. The one-use private key is never written to disk.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__.'/../app/Support/PersonalRelease.php';
$version = PersonalRelease::VERSION;
$base = $argv[1].'/NEXVARY-ME-'.$version;
if (! is_file($base.'.zip')) {
    exit(1);
}
$key = sodium_crypto_sign_keypair();
$data = json_encode(['product' => 'NEXVARY-ME', 'version' => $version, 'from' => ['1.0.0-rc.3'], 'php' => '8.3.0', 'sha256' => hash_file('sha256', $base.'.zip')], JSON_THROW_ON_ERROR)."\n";
foreach (['json' => $data, 'sig' => bin2hex(sodium_crypto_sign_detached($data, sodium_crypto_sign_secretkey($key))), 'pub' => bin2hex(sodium_crypto_sign_publickey($key))] as $ext => $bytes) {
    if (file_put_contents($base.'.'.$ext, $bytes) !== strlen($bytes)) {
        exit(1);
    }
}
sodium_memzero($key);
