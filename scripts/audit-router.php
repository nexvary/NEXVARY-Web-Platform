<?php

// Isolated CI router behind the local TLS proxy. Never included in cPanel output.
$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = 8443;
$public = getenv('NEXVARY_AUDIT_WEB_ROOT') ?: dirname(__DIR__).'/public';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = realpath($public.$path);
if ($path !== '/' && $file !== false && str_starts_with($file, $public.'/') && is_file($file)) {
    return false;
}
require $public.'/index.php';
