<?php

// Offline qualification jobs must never receive a signing credential.
if (PHP_SAPI !== 'cli' || getenv('GITHUB_ACTIONS') !== 'true' || getenv('GITHUB_EVENT_NAME') !== 'workflow_dispatch'
    || getenv('GITHUB_REPOSITORY') !== 'nexvary/NEXVARY-Web-Platform'
    || getenv('GITHUB_REF') !== 'refs/heads/feature/me-nexvary-personal-portfolio') {
    exit(1);
}
$pin = '1208d43b7c188ba556d3d6555b2cf70f8f9df23705a3b4c7f0fc2fd9f61447f7';
$base = 'docs/personal-site/dist/NEXVARY-ME-1.0.0-rc.6.42';
$raw = file_get_contents($base.'.json');
$data = json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
if (! hash_equals(hash('sha256', $raw), (string) getenv('APPROVED_MANIFEST')) ||
    ! hash_equals($data['source'], (string) getenv('APPROVED_SOURCE')) ||
    $data['version'] !== '1.0.0-rc.6.42' || $data['product'] !== 'NEXVARY-ME' ||
    $data['from'] !== ['1.0.0-rc.6.41'] || $data['signer_sha256'] !== hash('sha256', hex2bin($pin)) ||
    file_get_contents($base.'.pub') !== $pin || hash_file('sha256', $base.'.zip') !== $data['sha256'] ||
    hash_file('sha256', $base.'.files.json') !== $data['files_sha256'] || file_exists($base.'.sig')) {
    exit(1);
}
$seed = base64_decode((string) getenv('PERSONAL_ED25519_SEED'), true);
putenv('PERSONAL_ED25519_SEED');
if ($seed === false || strlen($seed) !== SODIUM_CRYPTO_SIGN_SEEDBYTES) {
    exit(1);
}
$key = sodium_crypto_sign_seed_keypair($seed);
sodium_memzero($seed);
$private = sodium_crypto_sign_secretkey($key);
try {
    if (! hash_equals(hex2bin($pin), sodium_crypto_sign_publickey($key))) {
        throw new RuntimeException('Publisher key mismatch');
    }
    $signature = sodium_crypto_sign_detached($raw, $private);
    if (! sodium_crypto_sign_verify_detached($signature, $raw, hex2bin($pin))) {
        throw new RuntimeException('Invalid signature');
    }
    $out = fopen($base.'.sig', 'xb');
    if (! $out || fwrite($out, bin2hex($signature)) !== 128) {
        throw new RuntimeException('Write error');
    }
    fclose($out);
} finally {
    sodium_memzero($private);
    sodium_memzero($key);
}
