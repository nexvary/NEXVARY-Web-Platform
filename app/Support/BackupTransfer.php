<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;
use Symfony\Component\Process\Process;

/** Portable TAR.GZ envelope. The payload always remains an AES-encrypted ZIP. */
final class BackupTransfer
{
    public static function export(BackupManager $vault, string $id, string $output): void
    {
        $vault->checkReceipt($id);
        $path = $vault->path($id);
        $dir = dirname($path);
        if (file_exists($output) || is_link($output) || realpath(dirname($output)) !== dirname($output)
            || (fileperms(dirname($output)) & 0777) !== 0700 || str_starts_with($output, $dir.'/')) {
            throw new RuntimeException('Require a new private transfer destination');
        }
        $temporary = $output.'.'.bin2hex(random_bytes(8)).'.part';
        $out = fopen($temporary, 'xb');
        try {
            if (! $out || ! chmod($temporary, 0600)) {
                throw new RuntimeException('Cannot secure transfer');
            }
            $process = new Process(['tar', '-czf', '-', '--', basename($path), 'registry.json'], $dir, ['TAR_OPTIONS' => false], null, 600);
            $process->disableOutput();
            $process->run(static function ($type, $data) use ($out) {
                if ($type === Process::OUT && fwrite($out, $data) !== strlen($data)) {
                    throw new RuntimeException('Transfer write failed');
                }
            });
            if (! $process->isSuccessful() || ! fflush($out) || ! fsync($out) || ! fclose($out)) {
                throw new RuntimeException('Transfer incomplete');
            }
            foreach ([$path, $dir.'/registry.json'] as $input) {
                $read = new Process(['tar', '-xOzf', $temporary, '--', basename($input)], null, ['TAR_OPTIONS' => false], null, 600);
                $read->disableOutput();
                $digest = hash_init('sha256');
                $read->run(static function ($type, $data) use ($digest) {
                    if ($type === Process::OUT) {
                        hash_update($digest, $data);
                    }
                });
                if (! $read->isSuccessful() || ! hash_equals(hash_file('sha256', $input), hash_final($digest))) {
                    throw new RuntimeException('Transfer verification failed');
                }
            }
            if (! rename($temporary, $output)) {
                throw new RuntimeException('Transfer publication failed');
            }
        } finally {
            if (is_resource($out)) {
                fclose($out);
            }
            if (is_file($temporary) && ! is_link($temporary)) {
                unlink($temporary);
            }
        }
    }
}
