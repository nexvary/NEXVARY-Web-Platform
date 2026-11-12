<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use App\Support\Brand;
use App\Support\SiteTools;

final class SystemHealth
{
    public const VERSION = '0.3.0-dev';

    public function checks(): array
    {
        $driver = config('database.default');
        $checks = [
            'site_operations_available' => SiteTools::enabled(), 'php_84_or_newer' => version_compare(PHP_VERSION, '8.4.0', '>='),
            'debug_disabled' => ! config('app.debug'), 'application_key_format' => $this->validKey(),
            'https_origin' => str_starts_with((string) (Brand::enabled() ? config('white-label.origin') : Brand::profile()['origin']), 'https://'),
            'supported_database' => in_array($driver, ['sqlite', 'mysql', 'mariadb'], true),
            'database_extension' => extension_loaded($driver === 'sqlite' ? 'pdo_sqlite' : 'pdo_mysql'),
        ];
        foreach (['curl', 'dom', 'mbstring', 'openssl', 'fileinfo', 'pdo', 'tokenizer', 'xml', 'zip'] as $extension) {
            $checks['extension_'.$extension] = extension_loaded($extension);
        }
        foreach (['storage/framework/views', 'storage/framework/sessions', 'storage/framework/cache/data', 'storage/logs', 'bootstrap/cache'] as $directory) {
            $checks['writable_'.$directory] = is_dir(base_path($directory)) && is_writable(base_path($directory));
        }

        return $checks;
    }

    private function validKey(): bool
    {
        $key = (string) config('app.key');
        $key = str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7), true) : $key;

        return is_string($key) && strlen($key) === 32;
    }
}
