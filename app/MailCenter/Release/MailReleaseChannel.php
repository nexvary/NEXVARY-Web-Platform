<?php

declare(strict_types=1);

namespace App\MailCenter\Release;

use RuntimeException;

final class MailReleaseChannel
{
    public function __construct(private readonly string $source, private readonly string $publicKey) {}

    public function manifest(): array
    {
        $contents = '';
        $this->read(MailRelease::MANIFEST, 6 * 1024 * 1024, static function (string $part) use (&$contents): void {
            $contents .= $part;
        });

        return MailRelease::verify($contents, $this->publicKey);
    }

    public function download(string $destination): void
    {
        $output = fopen($destination, 'xb');
        if (! $output) {
            throw new RuntimeException('Cannot open update download.');
        }

        try {
            $this->read(MailRelease::PACKAGE, 220 * 1024 * 1024, static function (string $part) use ($output): void {
                if (fwrite($output, $part) !== strlen($part)) {
                    throw new RuntimeException('Cannot write update download.');
                }
            });
        } finally {
            fclose($output);
        }
    }

    private function read(string $name, int $maximum, callable $consume): void
    {
        $url = rtrim($this->source, '/').'/'.$name;
        if (str_starts_with($this->source, '/')) {
            if (! is_file($url) || is_link($url)) {
                throw new RuntimeException('Release channel file is unavailable.');
            }
        } else {
            $parts = parse_url($this->source);
            if (($parts['scheme'] ?? null) !== 'https' || ! isset($parts['host'])
                || array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($parts))) {
                throw new RuntimeException('A configured HTTPS Mail Center origin is required.');
            }
        }

        $context = stream_context_create(['http' => ['follow_location' => 0, 'timeout' => 10]]);
        $input = @fopen($url, 'rb', context: $context);
        if (! $input) {
            throw new RuntimeException('Cannot read the Mail Center channel.');
        }

        try {
            $remaining = $maximum;
            $deadline = microtime(true) + 180;
            while (! feof($input)) {
                $data = fread($input, 65536);
                if ($data === false || ($data === '' && ! feof($input)) || microtime(true) > $deadline
                    || ($remaining -= strlen($data)) < 0) {
                    throw new RuntimeException('Incomplete or oversized Mail Center channel response.');
                }
                $consume($data);
            }
        } finally {
            fclose($input);
        }
    }
}
