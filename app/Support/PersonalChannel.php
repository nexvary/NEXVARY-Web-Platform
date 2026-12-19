<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;

final class PersonalChannel
{
    private const INDEX = 'https://api.github.com/repos/nexvary/NEXVARY-Web-Platform/contents/docs/personal-site/dist?ref=feature%2Fme-nexvary-personal-portfolio';

    private const FILE = 'https://raw.githubusercontent.com/nexvary/NEXVARY-Web-Platform/feature/me-nexvary-personal-portfolio/docs/personal-site/dist/NEXVARY-ME-';

    private const PIN = '3e58f7436953d53594b7294ecc8b6cb249532eaf96eaab425b7cad3a78bc16d6';

    public static function history(string $root): array
    {
        $path = $root.'/me-history.jsonl';
        if (! is_file($path) || is_link($path) || ! ($stream = fopen($path, 'rb'))) {
            return [];
        }
        try {
            $offset = max(0, fstat($stream)['size'] - 65536);
            if (fseek($stream, $offset) !== 0) {
                return [];
            }
            $lines = explode("\n", rtrim((string) fread($stream, 65536)));
            if ($offset) {
                array_shift($lines);
            }

            return array_reverse(array_slice($lines, -20));
        } finally {
            fclose($stream);
        }
    }

    private function receive(string $url, int $limit, ?string $file = null): string
    {
        $response = Http::withoutRedirecting()->connectTimeout(8)->timeout(90)
            ->withOptions(['stream' => true])->get($url);
        if (! $response->ok() || (int) $response->header('Content-Length') > $limit) {
            throw new RuntimeException('download');
        }
        $stream = $response->toPsrResponse()->getBody();
        $out = $file ? fopen($file, 'xb') : null;
        $text = '';
        try {
            if ($file && (! $out || ! chmod($file, 0600))) {
                throw new RuntimeException('storage');
            }
            while (! $stream->eof()) {
                $chunk = $stream->read(65536);
                $limit -= strlen($chunk);
                if ($limit < 0 || ($chunk === '' && ! $stream->eof())) {
                    throw new RuntimeException('download');
                }
                if ($out) {
                    if (fwrite($out, $chunk) !== strlen($chunk)) {
                        throw new RuntimeException('storage');
                    }
                } else {
                    $text .= $chunk;
                }
            }
            if ($out && (! fflush($out) || ! fsync($out))) {
                throw new RuntimeException('storage');
            }

            return $text;
        } finally {
            $stream->close();
            if (is_resource($out)) {
                fclose($out);
            }
        }
    }

    public function check(string $root, string $current, bool $stage = false, ?string $expected = null): ?array
    {
        $keyFile = $root.'/me-trust.pub';
        if (realpath($keyFile) !== $keyFile || ! is_file($keyFile)) {
            throw new RuntimeException('publisher');
        }
        $key = trim(file_get_contents($keyFile));
        if (! preg_match('/^[a-f0-9]{64}$/D', $key) || ! hash_equals(self::PIN, hash('sha256', hex2bin($key)))) {
            throw new RuntimeException('publisher');
        }
        $index = json_decode($this->receive(self::INDEX, 2097152), true, 8, JSON_THROW_ON_ERROR);
        if (! is_array($index) || ! array_is_list($index) || ! $index || count($index) >= 1000) {
            throw new RuntimeException('catalog');
        }
        $sizes = array_column($index, 'size', 'name');
        $versions = [];
        foreach ($sizes as $name => $size) {
            if (preg_match('/^NEXVARY-ME-(\d+\.\d+\.\d+(?:-rc\.\d+(?:\.\d+)?)?)\.sig$/D', $name, $match)
                && version_compare($match[1], $current, '>')) {
                $versions[] = $match[1];
            }
        }
        if (! $versions) {
            return null;
        }
        usort($versions, 'version_compare');
        $version = end($versions);
        $url = self::FILE.$version;
        $raw = $this->receive($url.'.json', 4096);
        $signature = trim($this->receive($url.'.sig', 256));
        $data = PersonalRelease::manifest($version, $current, $key, $raw, $signature);
        $name = 'NEXVARY-ME-'.$version;
        $size = (int) ($sizes[$name.'.zip'] ?? 0);
        if ($size < 1 || $size > 134217728) {
            throw new RuntimeException('download');
        }
        $info = ['version' => $version, 'sha256' => $data['sha256'], 'bytes' => $size,
            'notes' => is_string($data['notes'] ?? null) ? mb_substr($data['notes'], 0, 1500) : '',
            'digest' => hash('sha256', $raw)];
        if (! $stage) {
            return $info;
        }
        if (! hash_equals($info['digest'], $expected ?? '')) {
            throw new RuntimeException('version');
        }
        $dir = $root.'/me-releases';
        if (realpath($dir) !== $dir || ! is_dir($dir) || (fileperms($dir) & 0077) || disk_free_space($dir) < $size + 33554432) {
            throw new RuntimeException('storage');
        }
        $lock = $dir.'/.download.lock';
        if (is_link($lock) || ! ($handle = fopen($lock, 'c')) || ! flock($handle, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('busy');
        }
        $tmp = $dir.'/.incoming';
        if (! mkdir($tmp, 0700)) {
            throw new RuntimeException('storage');
        }
        $files = [];
        try {
            foreach (['.zip' => $data['sha256'], '.files.json' => $data['files_sha256'], '.sig' => hash('sha256', $signature), '.json' => $info['digest']] as $suffix => $digest) {
                $target = $dir.'/'.$name.$suffix;
                if (is_link($target) || (file_exists($target) && (! is_file($target) || ! hash_equals($digest, hash_file('sha256', $target))))) {
                    throw new RuntimeException('conflict');
                }
                if (file_exists($target)) {
                    continue;
                }
                $file = $tmp.'/'.$name.$suffix;
                $files[$file] = $target;
                if ($suffix === '.json' || $suffix === '.sig') {
                    $bytes = $suffix === '.json' ? $raw : $signature;
                    if (file_put_contents($file, $bytes) !== strlen($bytes) || ! chmod($file, 0600)) {
                        throw new RuntimeException('storage');
                    }
                } else {
                    $this->receive($url.$suffix, $suffix === '.zip' ? $size : 16777216, $file);
                }
                if (! hash_equals($digest, hash_file('sha256', $file)) || ($suffix === '.zip' && filesize($file) !== $size)) {
                    throw new RuntimeException('checksum');
                }
            }
            // Publish the signed manifest last. Never replace an operator's file.
            foreach ($files as $file => $target) {
                if (! link($file, $target)) {
                    throw new RuntimeException('storage');
                }
            }
            PersonalRelease::verify($root, $version, $current);

            return $info;
        } finally {
            foreach ($files as $file => $target) {
                if (is_file($file) && ! is_link($file)) {
                    unlink($file);
                }
            }
            rmdir($tmp);
            fclose($handle);
        }
    }
}
