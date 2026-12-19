<?php

declare(strict_types=1);

namespace App\Support;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

/** Each caller must hold the installation lock throughout the transaction. */
final class BackupManager
{
    private string $index;

    private array $rows = [];

    private string $password;

    public function __construct(private string $dir, private string $site, string $key)
    {
        if (strlen($key) < 32 || ! in_array($site, ['main', 'me'], true)) {
            throw new RuntimeException('Backup key or site unavailable');
        }
        $this->password = hash_hkdf('sha256', $key, 32, 'nexvary-backup-v1/'.$site);
        if (! file_exists($dir) && ! mkdir($dir, 0700)) {
            throw new RuntimeException('Private storage unavailable');
        }
        if (realpath($dir) !== $dir || is_link($dir) || (fileperms($dir) & 0777) !== 0700 || ! is_writable($dir)) {
            throw new RuntimeException('Unsafe vault');
        }
        $this->index = $dir.'/registry.json';
        if (is_link($this->index)) {
            throw new RuntimeException('Registry link refused');
        }
        if (file_exists($this->index)) {
            [$raw, $mac] = json_decode(file_get_contents($this->index), true, flags: JSON_THROW_ON_ERROR);
            if (! hash_equals(hash_hmac('sha256', $raw, $this->password), $mac)) {
                throw new RuntimeException('Registry authentication failed');
            }
            $this->rows = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
        } elseif (count(scandir($dir)) > 2) {
            throw new RuntimeException('Missing registry');
        } else {
            $this->save();
        }
    }

    private function save(): void
    {
        $raw = json_encode($this->rows, JSON_THROW_ON_ERROR);
        $data = json_encode([$raw, hash_hmac('sha256', $raw, $this->password)], JSON_THROW_ON_ERROR);
        $tmp = $this->index.'.next';
        $out = fopen($tmp, 'xb');
        if (! $out) {
            throw new RuntimeException('Registry commit failed');
        }
        $inode = fstat($out)['ino'];
        try {
            if (! chmod($tmp, 0600) || fwrite($out, $data) !== strlen($data)
                || ! fflush($out) || ! fsync($out) || ! fclose($out) || ! rename($tmp, $this->index)) {
                throw new RuntimeException('Registry commit failed');
            }
        } finally {
            if (is_resource($out)) {
                fclose($out);
            }
            clearstatcache(true, $tmp);
            if (realpath($tmp) === $tmp && fileinode($tmp) === $inode) {
                unlink($tmp);
            }
        }
    }

    public function rows(): array
    {
        return $this->rows;
    }

    public function path(string $id): string
    {
        if (! preg_match('/^[a-f0-9]{24}$/D', $id)) {
            throw new RuntimeException('Bad identifier');
        }
        $path = $this->dir.'/'.$id.'.zip';
        if (is_link($path)) {
            throw new RuntimeException('Archive link refused');
        }

        return $path;
    }

    private function member(string $name): void
    {
        if (str_contains($name, '\\') || str_contains($name, "\0")
            || array_intersect(['', '.', '..'], explode('/', $name))) {
            throw new RuntimeException('Invalid member');
        }
    }

    public static function inventory(string $root): array
    {
        if (! is_dir($root) || realpath($root) !== $root) {
            throw new RuntimeException('Unsafe source');
        }
        $files = [];
        $tree = new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS);
        foreach (new RecursiveIteratorIterator($tree, RecursiveIteratorIterator::SELF_FIRST) as $item) {
            if ($item->isLink() || (! $item->isFile() && ! $item->isDir())) {
                throw new RuntimeException('Special file refused');
            }
            $name = substr($item->getPathname(), strlen($root) + 1);
            $files[$name] = $item->isDir() ? null : hash_file('sha256', $item->getPathname());
        }
        ksort($files);

        return $files;
    }

    // The authenticated registry is authoritative. Unknown files never become cleanup candidates.
    public function reviewRequired(): bool
    {
        $unknown = 0;
        foreach (new FilesystemIterator($this->dir) as $item) {
            $name = $item->getFilename();
            if ($name === 'registry.json') {
                continue;
            }
            if ($name === 'registry.json.next' || $item->isLink()) {
                return true;
            }
            if (! str_ends_with($name, '.zip') || ! isset($this->rows[substr($name, 0, -4)])) {
                if (++$unknown >= 4) {
                    return true;
                }
            }
        }

        return count(array_filter($this->rows, static fn ($r) => in_array($r['status'], ['PENDING', 'QUARANTINED', 'EXPIRING'], true))) >= 2;
    }

    public function create(string $id, string $source, string $from, string $to, ?string $vendor = null, ?array $sources = null): array
    {
        if ($this->reviewRequired()) {
            throw new RuntimeException('Recovery storage needs inspection');
        }
        $path = $this->path($id);
        if (isset($this->rows[$id]) || file_exists($path) || str_starts_with($this->dir.'/', $source.'/')) {
            throw new RuntimeException('Unsafe destination');
        }
        $files = self::inventory($source);
        if ($vendor !== null) {
            $files['old-vendor'] = null;
            foreach (self::inventory($vendor) as $name => $digest) {
                $files['old-vendor/'.$name] = $digest;
            }
            ksort($files);
        }
        if ($sources !== null) {
            foreach ($sources as $name => $file) {
                $this->member($name);
                if (array_key_exists($name, $files) || ($file !== null && (! is_file($file) || realpath($file) !== $file))) {
                    throw new RuntimeException('Unsafe full snapshot source');
                }
                $files[$name] = $file === null ? null : hash_file('sha256', $file);
            }
            ksort($files);
        }
        $required = $sources !== null ? ['db', 'manifest', 'app/.env', 'app/artisan', 'app/vendor/autoload.php', 'web/index.php'] : ($this->site === 'me'
            ? ['manifest', 'db', 'nexvary_me/.env', 'nexvary_me/artisan', 'public_html/index.php', 'nexvary_me/vendor/autoload.php']
            : ['ledger.json', 'old-vendor/autoload.php']);
        foreach ($required as $name) {
            if (empty($files[$name]) || ! filesize($sources[$name] ?? ($vendor !== null && str_starts_with($name, 'old-vendor/') ? $vendor.substr($name, 10) : $source.'/'.$name))) {
                throw new RuntimeException('Missing recovery component');
            }
        }
        $tmp = $path.'.part';
        $zip = new ZipArchive;
        if (is_link($tmp) || $zip->open($tmp, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('Cannot start archive');
        }
        $password = bin2hex($this->password);
        foreach ($files as $name => $hash) {
            $this->member($name);
            if ($hash === null) {
                if (! $zip->addEmptyDir($name)) {
                    throw new RuntimeException('Directory archive failed');
                }
            } elseif (! $hash || ! $zip->addFile($sources[$name] ?? ($vendor !== null && str_starts_with($name, 'old-vendor/') ? $vendor.substr($name, 10) : $source.'/'.$name), $name)
                || ! $zip->setEncryptionName($name, ZipArchive::EM_AES_256, $password)) {
                throw new RuntimeException('Encrypted archive failed');
            }
        }
        if (! $zip->close() || ! chmod($tmp, 0600)) {
            throw new RuntimeException('Archive write failed');
        }
        $this->read($tmp, $files);
        if (! rename($tmp, $path)) {
            throw new RuntimeException('Archive publication failed');
        }
        $this->rows[$id] = [
            'site' => $this->site, 'source' => $from, 'target' => $to, 'created' => gmdate('c'),
            'verified' => gmdate('c'), 'type' => $sources !== null || $this->site === 'me' ? 'full' : 'delta',
            'database' => $sources !== null || $this->site === 'me', 'bytes' => filesize($path),
            'files' => count(array_filter($files)), 'sha256' => hash_file('sha256', $path),
            'schema' => 1, 'status' => $vendor === null && $sources === null ? 'VERIFIED' : 'PENDING', 'protected' => false, 'eligible' => true,
            'inventory' => hash('sha256', json_encode($files, JSON_THROW_ON_ERROR)),
        ];
        $this->save();

        return $files;
    }

    private function read(string $path, ?array $expected = null, ?string $dest = null, bool $resume = false): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true || ! $zip->setPassword(bin2hex($this->password))) {
            throw new RuntimeException('Cannot read archive');
        }
        if ($dest !== null && ((! ($resume && is_dir($dest)) && ! mkdir($dest, 0700))
            || realpath($dest) !== $dest || (fileperms($dest) & 0777) !== 0700)) {
            throw new RuntimeException('Extraction requires a new private directory');
        }
        $bytes = 0;
        if ($zip->numFiles > 200000) {
            throw new RuntimeException('Archive exceeds file budget');
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $bytes += $zip->statIndex($i)['size'];
            $zip->getExternalAttributesIndex($i, $os, $bits);
            if ((($bits >> 16) & 0170000) === 0120000 || $bytes > 25000000000) {
                throw new RuntimeException('Unsafe archive or excessive expansion');
            }
        }
        if ($dest !== null && disk_free_space($dest) < $bytes + 33554432) {
            throw new RuntimeException('Insufficient recovery headroom');
        }
        $seen = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->getNameIndex($i);
            $name = rtrim($entry, '/');
            $this->member($name);
            if (array_key_exists($name, $seen)) {
                throw new RuntimeException('Duplicate member');
            }
            if ($entry !== $name) {
                if ($dest !== null && ! ($resume && is_dir($dest.'/'.$name) && realpath($dest.'/'.$name) === $dest.'/'.$name)
                    && ! mkdir($dest.'/'.$name, 0700)) {
                    throw new RuntimeException('Directory restore failed');
                }
                $seen[$name] = null;

                continue;
            }
            $stream = $zip->getStream($entry);
            $existing = $resume && $dest !== null && is_file($dest.'/'.$name);
            if ($existing && (realpath($dest.'/'.$name) !== $dest.'/'.$name || stat($dest.'/'.$name)['nlink'] !== 1)) {
                throw new RuntimeException('Unsafe partial extraction');
            }
            $out = $dest === null ? null : fopen($dest.'/'.$name, $existing ? 'r+b' : 'xb');
            $left = $existing ? fstat($out)['size'] : 0;
            if (! $stream || ($dest !== null && (! $out || ! chmod($dest.'/'.$name, 0600)))) {
                throw new RuntimeException('Cannot open private recovery stream');
            }
            $ctx = hash_init('sha256');
            $size = 0;
            while (! feof($stream)) {
                $chunk = fread($stream, 65536);
                if ($chunk === false || ($chunk === '' && ! feof($stream))) {
                    throw new RuntimeException('Archive stream failed');
                }
                $prefix = min($left, strlen($chunk));
                if ($prefix > 0 && fread($out, $prefix) !== substr($chunk, 0, $prefix)) {
                    throw new RuntimeException('Changed partial recovery file');
                }
                $left -= $prefix;
                if ($out !== null && $prefix < strlen($chunk)
                    && fwrite($out, substr($chunk, $prefix)) !== strlen($chunk) - $prefix) {
                    throw new RuntimeException('Extraction write failed');
                }
                hash_update($ctx, $chunk);
                $size += strlen($chunk);
            }
            fclose($stream);
            if ($left || ($out !== null && ! fclose($out)) || $size !== $zip->statIndex($i)['size']) {
                throw new RuntimeException('Truncated entry');
            }
            $seen[$name] = hash_final($ctx);
        }
        $zip->close();
        if ($expected !== null && $expected !== $seen) {
            throw new RuntimeException('Source changed during compression');
        }

        return hash('sha256', json_encode($seen, JSON_THROW_ON_ERROR));
    }

    /** Validate immutable bytes against the authenticated post-decryption receipt. */
    public function checkReceipt(string $id): void
    {
        $path = $this->path($id);
        $row = $this->rows[$id] ?? null;
        if (! $row || $row['schema'] !== 1 || $row['site'] !== $this->site || ! is_file($path)
            || ! hash_equals($row['sha256'], hash_file('sha256', $path))) {
            throw new RuntimeException('Archive receipt mismatch');
        }
    }

    public function verify(string $id, ?string $dest = null): void
    {
        $path = $this->path($id);
        $row = $this->rows[$id] ?? null;
        if (! $row || $row['schema'] !== 1 || $row['site'] !== $this->site || ! is_file($path)
            || ! hash_equals($row['sha256'], hash_file('sha256', $path))
            || ! hash_equals($row['inventory'], $this->read($path, null, $dest))) {
            throw new RuntimeException('Recovery verification failed');
        }
    }

    public function resumeTrial(string $id, string $destination): void
    {
        $this->checkReceipt($id);
        if ($this->rows[$id]['status'] !== 'PENDING' || ! hash_equals($this->rows[$id]['inventory'],
            $this->read($this->path($id), null, $destination, true))) {
            throw new RuntimeException('Trial inventory mismatch');
        }
    }

    public function inspect(string $id): void
    {
        if (! isset($this->rows[$id])) {
            throw new RuntimeException('Unknown archive');
        }
        try {
            $this->verify($id);
        } catch (\Throwable $error) {
            $row = &$this->rows[$id];
            if ($row['status'] === 'VERIFIED') {
                $row['status'] = 'QUARANTINED';
                $row['eligible'] = false;
                $row['protected'] = true;
                $row['failure'] = 'integrity-check-failed';
                $this->save();
            }
            throw $error;
        }
        $this->rows[$id]['verified'] = gmdate('c');
        $this->save();
    }

    public function consumed(string $id): void
    {
        $this->rows[$id]['status'] = 'RESTORED';
        $this->rows[$id]['eligible'] = false;
        $this->save();
    }

    public function activate(string $id): void
    {
        $this->checkReceipt($id);
        if (($this->rows[$id]['status'] ?? null) !== 'PENDING') {
            throw new RuntimeException('Invalid archive promotion');
        }
        $this->rows[$id]['status'] = 'VERIFIED';
        $this->save();
    }

    public function protect(string $id, bool $value): void
    {
        $this->checkReceipt($id);
        if ($this->rows[$id]['status'] !== 'VERIFIED') {
            throw new RuntimeException('Inactive recovery record');
        }
        $this->rows[$id]['protected'] = $value;
        $this->save();
    }

    /** Under the installation lock, after a successful recovery only. */
    public function retireAttempt(string $id, string $status): void
    {
        $row = $this->rows[$id] ?? null;
        if (! $row || array_key_last($this->rows) !== $id || $row['protected']
            || $row['status'] !== $status || $status !== ($row['type'] === 'delta' ? 'PENDING' : 'VERIFIED')) {
            throw new RuntimeException('Ambiguous recovery attempt');
        }
        $retained = 0;
        foreach ($this->rows as $other => $prior) {
            $this->checkReceipt($other);
            if ($other !== $id && $prior['status'] === 'VERIFIED' && $prior['eligible']) {
                $retained++;
            }
        }
        // An independent full snapshot can still fill a vacant retention slot.
        if ($row['type'] === 'full' && $retained < 2) {
            return;
        }
        $this->rows[$id]['status'] = 'EXPIRING';
        $this->rows[$id]['eligible'] = false;
        $this->save();
        if (! unlink($this->path($id))) {
            throw new RuntimeException('Attempt archive retained');
        }
        unset($this->rows[$id]);
        $this->save();
    }

    public function cleanup(bool $execute = false, int $keep = 2, int $history = 0): array
    {
        $bytes = 0;
        $active = [];
        $retired = [];
        foreach ($this->rows as $id => $row) {
            if ($row['status'] === 'EXPIRING') {
                if (is_file($this->path($id))) {
                    $this->checkReceipt($id);
                }
                $retired[] = $id;

                continue;
            }
            $this->checkReceipt($id);
            if ($row['status'] === 'RESTORED') {
                if (! $row['protected']) {
                    $retired[] = $id;
                }
            } else {
                $active[$id] = $row;
            }
        }
        $expired = BackupPolicy::expired($active, $keep, $history);
        if (count($active) >= $keep) {
            $expired = array_merge($expired, $retired);
        }
        foreach ($expired as $id) {
            $bytes += $this->rows[$id]['bytes'];
            if ($execute) {
                $path = $this->path($id);
                $this->rows[$id]['status'] = 'EXPIRING';
                $this->rows[$id]['eligible'] = false;
                $this->save();
                if (file_exists($path) && ! unlink($path)) {
                    throw new RuntimeException('Expired archive retained');
                }
                unset($this->rows[$id]);
                $this->save();
            }
        }
        if ($execute && $expired) {
            foreach (array_slice(array_keys($active), -$keep) as $id) {
                $this->checkReceipt($id);
            }
        }

        return ['ids' => $expired, 'bytes' => $bytes, 'inodes' => count($expired)];
    }
}
