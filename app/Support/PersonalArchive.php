<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class PersonalArchive
{
    // Portable editorial snapshot. Authentication records and audit events stay in the full DB backup.
    private const TABLES = ['content_blocks', 'personal_revisions', 'contact_requests'];

    public static function snapshot(): string
    {
        $disk = Storage::disk('local');
        $name = 'archives/'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(6)).'.enc';
        $payload = DB::transaction(function () use ($disk) {
            $tables = [];
            foreach (self::TABLES as $table) {
                $tables[$table] = DB::table($table)->get();
            }
            $files = [];
            foreach ($tables['content_blocks'] as $row) {
                if (str_starts_with($row->key, 'asset.')) {
                    $hash = substr($row->key, 6);
                    $binary = $disk->get('personal/'.$hash);
                    if (! is_string($binary) || hash('sha256', $binary) !== $hash) {
                        throw new RuntimeException('Missing or damaged media.');
                    }
                    $files[$hash] = base64_encode($binary);
                }
            }

            return json_encode(compact('tables', 'files'), JSON_THROW_ON_ERROR);
        });
        if (! $disk->put($name, Crypt::encryptString($payload))) {
            throw new RuntimeException('Snapshot write failed.');
        }

        return $name;
    }

    public static function restore(string $name): void
    {
        if (! preg_match('~^archives/[0-9a-f-]+\.enc$~D', $name)) {
            throw new RuntimeException('Invalid archive path.');
        }
        $disk = Storage::disk('local');
        $data = json_decode(Crypt::decryptString($disk->get($name)), true, flags: JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($disk, $data) {
            foreach (self::TABLES as $table) {
                if (DB::table($table)->exists()) {
                    throw new RuntimeException('Restore only into empty editorial tables.');
                }
                foreach ($data['tables'][$table] as $row) {
                    DB::table($table)->insert($row);
                }
            }
            foreach ($data['files'] as $hash => $encoded) {
                $raw = base64_decode($encoded, true);
                if ($raw === false || hash('sha256', $raw) !== $hash || ! $disk->put('personal/'.$hash, $raw)) {
                    throw new RuntimeException('Media integrity or storage failure.');
                }
            }
        });
    }
}
