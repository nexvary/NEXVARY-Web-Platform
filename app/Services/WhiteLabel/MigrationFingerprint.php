<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

final class MigrationFingerprint
{
    public static function current(): string
    {
        $files = glob(database_path('migrations/*.php')) ?: [];
        sort($files);
        $context = hash_init('sha256');
        foreach ($files as $file) {
            hash_update($context, basename($file)."\0".hash_file('sha256', $file)."\n");
        }

        return hash_final($context);
    }
}
