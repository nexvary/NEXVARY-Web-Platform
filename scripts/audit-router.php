<?php

use Illuminate\Http\Request;

// Isolated CI router behind the local TLS proxy. Never included in cPanel output.
$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = 8443;
$public = getenv('NEXVARY_AUDIT_WEB_ROOT') ?: dirname(__DIR__).'/public';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = realpath($public.$path);
if ($path !== '/' && $file !== false && str_starts_with($file, $public.'/') && is_file($file)) {
    return false;
}
if (PHP_SAPI === 'cli-server' && getenv('NEXVARY_VISUAL_TESTS') === '1' && getenv('NEXVARY_VISUAL_MAIL_PROVIDER') === '1'
    && $public === dirname(__DIR__).'/public' && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    define('LARAVEL_START', microtime(true));
    require dirname(__DIR__).'/vendor/autoload.php';
    $app = require dirname(__DIR__).'/bootstrap/app.php';
    $app->booted(static function (): void {
        if (! in_array(parse_url(config('app.url'), PHP_URL_HOST), ['localhost', '127.0.0.1'], true)) {
            throw new RuntimeException('The mail visual fixture requires a loopback APP_URL.');
        }
        require dirname(__DIR__).'/tests/Fixtures/mail-visual-provider.php';
        registerVisualMailProvider();
    });
    $app->handleRequest(Request::capture());

    return;
}

require $public.'/index.php';
