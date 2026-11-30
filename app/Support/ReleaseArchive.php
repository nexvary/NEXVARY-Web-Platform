<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use RuntimeException;
use ZipArchive;

final class ReleaseArchive
{
    public static function open(string $archive, string $sha256): ZipArchive
    {
        if (! is_file($archive) || ! hash_equals($sha256, hash_file('sha256', $archive))) {
            throw new RuntimeException('Archive checksum mismatch.');
        }

        $zip = new ZipArchive;
        if ($zip->open($archive, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Invalid ZIP.');
        }

        return $zip;
    }

    public static function extract(ZipArchive $zip, string $stage, array $entries, Closure $validatePath, ?string $marker = null): void
    {
        if (count($entries) > 20000 || $zip->numFiles > 20000 + (int) ($marker !== null)) {
            throw new RuntimeException('Archive inventory mismatch.');
        }

        $seen = [];
        $bytes = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $name = $stat['name'];
            if (isset($seen[$name])) {
                throw new RuntimeException('Duplicate ZIP entry.');
            }
            $seen[$name] = true;

            if ($name === $marker) {
                continue;
            }
            $validatePath($name);
            $hash = $entries[$name] ?? null;
            $zip->getExternalAttributesIndex($i, $opsys, $attributes);
            $mode = ($attributes >> 16) & 0170000;
            $bytes += $stat['size'];
            if (! is_string($hash) || ! preg_match('/^[a-f0-9]{64}$/D', $hash)
                || ! in_array($mode, [0, 0100000], true)
                || $stat['size'] > 50 * 1024 * 1024 || $bytes > 512 * 1024 * 1024) {
                throw new RuntimeException('Unsafe or oversized archive entry.');
            }

            $destination = $stage.'/'.$name;
            $directory = dirname($destination);
            if (! is_dir($directory) && ! mkdir($directory, 0750, true)) {
                throw new RuntimeException('Cannot create staging directory.');
            }
            $source = $zip->getStreamIndex($i);
            if ($source === false) {
                throw new RuntimeException('Cannot open archive entry.');
            }
            try {
                $out = fopen($destination, 'xb');
                if ($out === false) {
                    throw new RuntimeException('Cannot create staging file.');
                }
                try {
                    if (stream_copy_to_stream($source, $out, $stat['size'] + 1) !== $stat['size']) {
                        throw new RuntimeException('Incomplete archive extraction.');
                    }
                } finally {
                    fclose($out);
                }
            } finally {
                fclose($source);
            }
            if (! hash_equals($hash, hash_file('sha256', $destination))) {
                throw new RuntimeException('Payload hash mismatch.');
            }
        }

        if ($zip->numFiles !== count($entries) + (int) ($marker !== null) || ($marker !== null && ! isset($seen[$marker]))) {
            throw new RuntimeException('Archive inventory mismatch.');
        }
    }
}
