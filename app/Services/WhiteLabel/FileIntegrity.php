<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use App\Support\SiteTools;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class FileIntegrity
{
    /** Fixed source directories only: never hash secrets, uploads, logs or vendor code. */
    public function snapshot(): array
    {
        $files = [];
        foreach (['app', 'routes', 'config'] as $directory) {
            $root = realpath(base_path($directory));
            if ($root === false) {
                throw new RuntimeException('Integrity source directory unavailable.');
            }
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if ($file->isLink() || ! $file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }
                $real = $file->getRealPath();
                if ($real === false || ! str_starts_with($real, $root.DIRECTORY_SEPARATOR)) {
                    throw new RuntimeException('Integrity path escaped source directory.');
                }
                $relative = substr($real, strlen(base_path()) + 1);
                $hash = hash_file('sha256', $real);
                if ($hash === false) {
                    throw new RuntimeException('Unable to read integrity source file.');
                }
                $files[$relative] = $hash;
            }
        }
        ksort($files);

        return $files;
    }

    /** CLI-only baseline acceptance; no web action can silently trust changed code. */
    public function accept(string $release): void
    {
        abort_unless(SiteTools::ready(), 403);
        $hashes = $this->snapshot();
        DB::table('white_label_integrity_baselines')->insert([
            'release' => $release, 'hashes' => json_encode($hashes, JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
    }

    public function compare(): array
    {
        $baseline = DB::table('white_label_integrity_baselines')->latest('id')->first();
        if (! $baseline) {
            return ['status' => 'unconfigured', 'release' => null, 'created_at' => null, 'changes' => []];
        }
        $trusted = json_decode($baseline->hashes, true, flags: JSON_THROW_ON_ERROR);
        $current = $this->snapshot();
        $changes = [];
        foreach ($trusted as $path => $hash) {
            if (! isset($current[$path])) {
                $changes[] = ['path' => $path, 'kind' => 'removed'];
            } elseif (! hash_equals($hash, $current[$path])) {
                $changes[] = ['path' => $path, 'kind' => 'modified'];
            }
        }
        foreach (array_diff_key($current, $trusted) as $path => $hash) {
            $changes[] = ['path' => $path, 'kind' => 'added'];
        }

        return ['status' => $changes === [] ? 'unchanged' : 'review', 'release' => $baseline->release, 'created_at' => $baseline->created_at, 'changes' => $changes];
    }
}
