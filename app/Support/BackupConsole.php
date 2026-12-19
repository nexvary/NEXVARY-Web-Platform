<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Throwable;

final class BackupConsole
{
    public static function allowed(Request $request, string $ability): bool
    {
        return $request->user()?->role === 'owner'
            && in_array('backup.'.$ability, config('updates.abilities', []), true);
    }

    public static function overview(Request $request, ReleaseUpdater $updater): ?array
    {
        if (! self::allowed($request, 'view')) {
            return null;
        }
        try {
            $rows = $updater->installer()->backups('list');
            if (self::allowed($request, 'download')) {
                foreach (array_keys($rows) as $id) {
                    $rows[$id]['download'] = URL::temporarySignedRoute(
                        'admin.backups.download', now()->addMinutes(5), ['id' => $id]
                    );
                }
            }

            return [
                'rows' => (object) $rows,
                'health' => Cache::get('backup.health'),
                'keep' => config('updates.backups.keep'),
                'history' => config('updates.backups.history'),
                'result' => $request->session()->get('backup.result'),
                'abilities' => config('updates.abilities'),
            ];
        } catch (Throwable) {
            return ['unavailable' => true];
        }
    }

    public function __invoke(Request $request, ReleaseUpdater $updater, string $action)
    {
        abort_if($action === 'download' && ! $request->hasValidSignature(), 403);
        $permission = match ($action) {
            'preview', 'cleanup' => 'cleanup',
            'protect', 'unprotect' => 'configure',
            'verify', 'download' => $action,
            default => abort(404),
        };
        abort_unless(self::allowed($request, 'view') && self::allowed($request, $permission), 403);
        $id = null;
        if (! in_array($action, ['preview', 'cleanup'], true)) {
            $id = $request->validate(['id' => ['required', 'string', 'regex:/^[a-f0-9]{24}$/D']])['id'];
        }
        if ($action === 'cleanup') {
            $request->validate(['confirmed' => ['required', 'accepted']]);
        }
        try {
            $result = $updater->installer()->backups($action === 'download' ? 'verify' : $action, $id);
            if ($action === 'download') {
                return response()->download(storage_path('app/updates/vault-v1/'.$id.'.zip'), $id.'.zip', [
                    'Cache-Control' => 'no-store, private',
                ]);
            }

            return back()->with('backup.result', [
                'action' => $action, 'bytes' => $result['bytes'] ?? null, 'inodes' => $result['inodes'] ?? null,
            ]);
        } catch (Throwable) {
            return back()->with('backup.result', ['action' => 'failed']);
        }
    }
}
