<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

final class BackupPolicy
{
    public static function expired(array $rows, int $keep = 2, int $history = 0): array
    {
        if ($keep < 2 || $history < 0 || $history > 3) {
            throw new RuntimeException('Invalid retention policy');
        }
        $eligible = [];
        foreach ($rows as $id => $row) {
            if ($row['status'] !== 'VERIFIED' || ! $row['eligible']) {
                throw new RuntimeException('Uncertain recovery state');
            }
            $eligible[] = $id;
        }
        // Registry insertion order is serialized by the installation lock.
        $candidates = array_slice($eligible, 0, max(0, count($eligible) - $keep - $history));
        foreach ($rows as $id => $row) {
            if ($row['protected'] && $row['type'] === 'full') {
                $candidates = array_diff($candidates, [$id]);
            } elseif ($row['protected']) {
                // Preserve every intermediate delta back to a pinned version.
                $candidates = array_intersect($candidates, array_slice($eligible, 0, array_search($id, $eligible, true)));
            }
        }

        return array_values($candidates);
    }
}
