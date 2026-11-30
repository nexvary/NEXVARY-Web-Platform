<?php

declare(strict_types=1);

namespace App\Http\Controllers\MailCenter;

use App\MailCenter\Release\ReleaseControl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

final class ReleaseController
{
    public function index(Request $request): Response
    {
        $root = config('mail-center.release_root');
        $control = is_string($root) && $root !== '' ? new ReleaseControl($root) : null;
        $state = $control?->state() ?? [];
        $configured = $control !== null && is_file($root.'/control/runtime.lock');
        $canInstall = $configured && $request->user()->can('manage-mail-center');
        $pending = $configured && is_file($root.'/requests/pending.json');

        return Inertia::render('admin/updates', [
            'status' => [
                'current_version' => $control?->current()['version'] ?? config('updates.current_version'),
                'channel' => 'mail-update-channel',
                'manifest_url' => 'mail-update-channel',
                'configured' => $canInstall,
                'can_install' => $canInstall,
                'can_rollback' => isset($state['previous']),
                'admin_prefix' => '/'.trim((string) config('nexvary.admin_prefix'), '/'),
            ],
            'checked' => isset($state['candidate']) ? array_diff_key($state['candidate'], ['sha256' => true]) : null,
            'result' => null,
            'error' => $request->session()->get('update.error'),
            'operation' => $pending ? 'queued' : ($state['phase'] ?? 'idle'),
            'history' => $state['history'] ?? [],
        ]);
    }

    public function queue(Request $request, string $action): RedirectResponse
    {
        $root = config('mail-center.release_root');
        abort_unless(is_string($root) && $root !== '' && is_file($root.'/control/runtime.lock'), 503);
        $control = new ReleaseControl($root);
        $state = $control->state();
        $candidate = $state['candidate'] ?? null;
        $seen = $request->input('version');
        if ($action === 'install' && (! ($candidate['update_available'] ?? false)
            || ! is_string($seen) || $seen !== $candidate['available_version'])) {
            return back()->with('update.error', __('Check for updates again before starting installation.'));
        }

        try {
            $control->request($action, $candidate);
        } catch (RuntimeException) {
            return back()->with('update.error', __('The update service already has work queued or is unavailable.'));
        }

        return back();
    }
}
