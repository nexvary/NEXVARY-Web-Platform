<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\WhiteLabel\CommercialSiteOsUpdater;
use App\Support\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

final class WhiteLabelUpdatesController
{
    public function __construct(private readonly CommercialSiteOsUpdater $updater) {}

    public function index(Request $request): View
    {
        abort_unless(Brand::enabled(), 404);
        abort_unless(in_array($request->user()?->role, ['admin', 'owner'], true), 403);

        $locale = app()->getLocale();
        $brand  = ['name' => config('white-label.name', 'SiteOS'), 'logo' => config('white-label.logo', '/assets/white-label/mark.svg')];
        $status = $this->updater->status();

        return view('white-label.updates', [
            'locale'  => $locale,
            'brand'   => $brand,
            'status'  => $status,
            'checked' => session('siteos_update_checked'),
            'result'  => session('siteos_update_result'),
            'error'   => session('siteos_update_error'),
        ]);
    }

    public function check(Request $request): RedirectResponse
    {
        abort_unless(Brand::enabled(), 404);
        abort_unless(in_array($request->user()?->role, ['admin', 'owner'], true), 403);

        try {
            return back()->with('siteos_update_checked', $this->updater->check());
        } catch (RuntimeException $exception) {
            return back()->with('siteos_update_error', $exception->getMessage());
        }
    }

    public function install(Request $request): RedirectResponse
    {
        abort_unless(Brand::enabled(), 404);
        abort_unless($request->user()?->role === 'owner', 403);

        $request->validate([
            'version'    => ['required', 'string', 'max:40'],
            'sha256'     => ['required', 'regex:/^[a-f0-9]{64}$/i'],
            'descriptor' => ['required', 'string', 'max:8192'],
            'signature'  => ['required', 'string', 'max:512'],
        ]);

        try {
            $fresh = $this->updater->check();
            abort_unless(
                hash_equals((string) $fresh['available_version'], (string) $request->string('version'))
                && hash_equals((string) $fresh['sha256'], strtolower((string) $request->string('sha256')))
                && hash_equals((string) $fresh['descriptor'], (string) $request->string('descriptor')),
                409,
                'Update metadata changed. Please check for updates again.'
            );

            return back()->with('siteos_update_result', $this->updater->install($fresh));
        } catch (RuntimeException $exception) {
            return back()->with('siteos_update_error', $exception->getMessage());
        }
    }

    public function rollback(Request $request): RedirectResponse
    {
        abort_unless(Brand::enabled(), 404);
        abort_unless($request->user()?->role === 'owner', 403);

        try {
            return back()->with('siteos_update_result', $this->updater->rollback());
        } catch (RuntimeException $exception) {
            return back()->with('siteos_update_error', $exception->getMessage());
        }
    }
}
