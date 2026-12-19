<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Throwable;

final class BackupDashboard
{
    private function authorize(Request $request, string $ability): void
    {
        $user = $request->user();
        abort_unless($user?->role === 'owner' && $user->is_admin
            && (! config('nexvary.personal') || $user->can('personal-owner'))
            && in_array('view', config('backup.abilities'), true)
            && in_array($ability, config('backup.abilities'), true), 403);
    }

    public function index(Request $request)
    {
        $this->authorize($request, 'view');
        if ($request->header('X-Inertia')) {
            return Inertia::location(route('backup.index', $request->only('lang', 'theme')));
        }
        $rows = $state = $downloads = [];
        $health = Cache::get('backup.full.health.'.(config('nexvary.personal') ? 'me' : 'main'));
        $available = false;
        try {
            $manager = new FullBackup;
            $state = $manager->state();
            $rows = array_reverse($manager->rows(), true);
            foreach ($rows as $id => $row) {
                if ($row['status'] === 'VERIFIED' && in_array('download', config('backup.abilities'), true)) {
                    $downloads[$id] = URL::temporarySignedRoute('backup.download', now()->addMinutes(5), ['id' => $id]);
                }
            }
            $review = $manager->reviewRequired();
            $available = true;
        } catch (Throwable) {
            $rows = $state = $downloads = [];
        }

        return response()->view('backup-manager', ['review' => $review ?? false] + compact('rows', 'state', 'downloads', 'health', 'available'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function download(Request $request)
    {
        $this->authorize($request, 'download');
        $id = $request->validate(['id' => ['required', 'regex:/^[a-f0-9]{24}$/D']])['id'];
        try {
            $result = (new FullBackup)->run('download', $id, $request->user()->id);

            return response()->download($result['path'], $id.'.zip', ['Cache-Control' => 'private, no-store']);
        } catch (Throwable) {
            abort(409);
        }
    }

    public function operate(Request $request, string $action)
    {
        $this->authorize($request, match ($action) {
            'queue', 'cancel', 'resume-create' => 'create', 'pin', 'unpin' => 'pin', 'preview', 'cleanup' => 'cleanup',
            'verify', 'settings', 'restore' => $action,
            default => abort(404),
        });
        $options = $request->validate(match ($action) {
            'settings' => ['keep' => 'required|integer|between:2,10', 'history' => 'required|integer|between:0,3', 'hour' => 'sometimes|integer|between:0,23', 'early' => 'sometimes|integer|between:50,70', 'daily' => 'sometimes|boolean'],
            'cleanup' => ['confirmed' => 'accepted', 'digest' => ['required', 'regex:/^[a-f0-9]{64}$/D']],
            'cancel', 'resume-create' => ['op' => ['required', 'string', 'regex:/^[a-f0-9]{16}$/D']],
            'queue', 'preview' => [],
            default => ['id' => ['required', 'regex:/^[a-f0-9]{24}$/D']],
        });
        if ($action === 'restore') {
            $request->validate(['confirmed' => 'accepted']);
        }
        $id = $options['id'] ?? null;
        // Expensive decryption and extraction run under the existing CLI scheduler.
        $options['ownerRequest'] = true;
        $options['defer'] = in_array($action, ['resume-create', 'verify', 'restore'], true);
        try {
            $result = (new FullBackup)->run($action, $id, $request->user()->id, $options);
        } catch (Throwable) {
            BackupAlert::sendOnce('backup-'.$action.'-failed');

            return back()->with('backupStatus', 'failed');
        }

        return back()->with('backupStatus', $action)->with('preview', $action === 'preview' ? $result : null);
    }
}
