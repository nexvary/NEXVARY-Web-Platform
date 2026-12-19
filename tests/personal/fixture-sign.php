<?php

// Isolated integration fixture only. Never sign the release ZIP or write a secret key.
if (PHP_SAPI !== 'cli' || ! preg_match('~^/tmp/personal-rc6\.[A-Za-z0-9]{8}$~D', $argv[1]) || realpath($argv[1]) !== $argv[1]) {
    exit(1);
}
$root = $argv[1];
$base = $root.'/me-releases/NEXVARY-ME-1.0.0-rc.6';
if (! is_file($base.'.zip') || file_exists($root.'/me-trust.pub')) {
    exit(1);
}
$zip = new ZipArchive;
if ($zip->open($base.'.zip') !== true) {
    exit(1);
}
$marker = "TEST FIXTURE ONLY, NOT A RELEASE\n";
$zip->addFromString('INSTALL.md', $marker);
if (! $zip->close()) {
    exit(1);
}
$data = json_decode(file_get_contents($base.'.json'), true, 8, JSON_THROW_ON_ERROR);
if ($data['sha256'] === hash_file('sha256', $base.'.zip')) {
    exit(1);
}
$files = json_decode(file_get_contents($base.'.files.json'), true, 8, JSON_THROW_ON_ERROR);
$files['INSTALL.md'] = hash('sha256', $marker);
file_put_contents($base.'.files.json', json_encode($files, JSON_THROW_ON_ERROR));
$key = sodium_crypto_sign_keypair();
$pub = sodium_crypto_sign_publickey($key);
$data['signer_sha256'] = hash('sha256', $pub);
$data['sha256'] = hash_file('sha256', $base.'.zip');
$data['files_sha256'] = hash_file('sha256', $base.'.files.json');
$data['test_fixture'] = true;
$raw = json_encode($data, JSON_THROW_ON_ERROR);
file_put_contents($root.'/me-trust.pub', bin2hex($pub));
file_put_contents($base.'.json', $raw);
file_put_contents($base.'.sig', bin2hex(sodium_crypto_sign_detached($raw, sodium_crypto_sign_secretkey($key))));
sodium_memzero($key);
