<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\WhiteLabel\CloudflareWaf;
use App\Services\WhiteLabel\GoogleSearchConsole;
use App\Services\WhiteLabel\IntegrationVault;
use App\Services\WhiteLabel\PageSpeedMetrics;
use App\Services\WhiteLabel\ProviderUnavailable;
use App\Support\Brand;
use App\Support\SecurityAudit;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class WhiteLabelIntegrationsController
{
    public function index(Request $request, GoogleSearchConsole $google)
    {
        return view('white-label.integrations', [
            'brand' => Brand::profile(), 'locale' => $request->query('lang') === 'ar' ? 'ar' : 'en',
            'configured' => DB::table('white_label_integrations')->pluck('provider')->all(), 'googleReady' => $google->configured(),
            'snapshots' => DB::table('white_label_provider_snapshots')->latest('id')->limit(12)->get()->map(function (object $row): object {
                $row->data = json_decode($row->data, true, flags: JSON_THROW_ON_ERROR);

                return $row;
            }),
        ]);
    }

    public function export(int $id)
    {
        $snapshot = DB::table('white_label_provider_snapshots')->where('id', $id)->first();
        abort_unless($snapshot, 404);

        return response()->json(json_decode($snapshot->data, true, flags: JSON_THROW_ON_ERROR))
            ->header('Content-Disposition', 'attachment; filename="provider-snapshot-'.$id.'.json"');
    }

    public function save(Request $request, IntegrationVault $vault)
    {
        $provider = $request->validate(['provider' => ['required', Rule::in(['cloudflare', 'pagespeed'])]])['provider'];
        if ($provider === 'cloudflare') {
            $validated = $request->validate(['zone' => ['required', 'regex:/^[a-f0-9]{32}$/D'], 'token' => ['required', 'string', 'min:20', 'max:255', 'regex:/^[!-~]+$/D']]);
            $vault->save($provider, $validated);
        } else {
            $validated = $request->validate(['api_key' => ['required', 'string', 'min:10', 'max:255', 'regex:/^[A-Za-z0-9_-]+$/D']]);
            $vault->save($provider, ['key' => $validated['api_key']]);
        }
        SecurityAudit::record($request, 'integration.connected', ['provider' => $provider]);

        return back()->with('status', 'Credentials encrypted / تم تشفير بيانات الربط');
    }

    public function start(Request $request, GoogleSearchConsole $google)
    {
        $state = Str::random(64);
        $verifier = Str::random(64);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        try {
            $url = $google->authorizationUrl($state, $challenge);
        } catch (ProviderUnavailable $error) {
            return back()->withErrors(['provider' => $error->getMessage()]);
        }
        $request->session()->put('white_label.oauth', ['state' => $state, 'verifier' => $verifier, 'expires_at' => now()->addMinutes(10)->timestamp, 'owner' => $request->user()->id]);

        return redirect()->away($url);
    }

    public function callback(Request $request, GoogleSearchConsole $google)
    {
        $flow = $request->session()->pull('white_label.oauth');
        abort_unless(is_array($flow) && ($flow['owner'] ?? null) === $request->user()->id && ($flow['expires_at'] ?? 0) >= now()->timestamp
            && is_string($request->query('state')) && hash_equals($flow['state'], $request->query('state')), 403);
        $code = $request->query('code');
        if (! is_string($code) || $code === '' || strlen($code) > 4096) {
            return redirect()->route('admin.white-label.integrations')->withErrors(['provider' => 'Google authorization was not completed.']);
        }
        try {
            $google->exchange($code, $flow['verifier']);
        } catch (ProviderUnavailable $error) {
            return redirect()->route('admin.white-label.integrations')->withErrors(['provider' => $error->getMessage()]);
        } catch (ConnectionException) {
            return redirect()->route('admin.white-label.integrations')->withErrors(['provider' => 'Google could not be reached. Retry authorization.']);
        }
        SecurityAudit::record($request, 'integration.connected', ['provider' => 'search_console']);

        return redirect()->route('admin.white-label.integrations')->with('status', 'Google connected / تم ربط Google');
    }

    public function sync(Request $request, GoogleSearchConsole $google, CloudflareWaf $cloudflare, PageSpeedMetrics $pagespeed)
    {
        $validated = $request->validate(['provider' => ['required', Rule::in(['cloudflare', 'pagespeed', 'search_console', 'search_console_inspection'])], 'property' => ['nullable', 'string', 'max:300']]);
        try {
            match ($validated['provider']) {
                'cloudflare' => $cloudflare->inspect(),
                'pagespeed' => $pagespeed->measure(),
                'search_console_inspection' => $google->inspect($validated['property'] ?? ''),
                'search_console' => $google->sync($validated['property'] ?? ''),
            };
        } catch (ProviderUnavailable $error) {
            return back()->withErrors(['provider' => $error->getMessage()]);
        } catch (ConnectionException) {
            return back()->withErrors(['provider' => 'Provider connection failed. No credentials or provider error body were logged.']);
        }

        return back()->with('status', 'Provider snapshot saved / تم حفظ نتائج المزود');
    }

    public function properties(GoogleSearchConsole $google, IntegrationVault $vault)
    {
        try {
            $properties = $google->properties();
            $vault->snapshot('search_console_properties', ['properties' => $properties]);
        } catch (ProviderUnavailable $error) {
            return back()->withErrors(['provider' => $error->getMessage()]);
        } catch (ConnectionException) {
            return back()->withErrors(['provider' => 'Google could not be reached.']);
        }

        return back()->with('status', 'Properties loaded / تم تحميل المواقع المصرح بها');
    }

    public function disconnect(Request $request, string $provider)
    {
        abort_unless(in_array($provider, ['cloudflare', 'pagespeed', 'search_console'], true), 404);
        DB::transaction(function () use ($provider): void {
            DB::table('white_label_integrations')->where('provider', $provider)->delete();
            DB::table('white_label_provider_snapshots')->whereIn('provider', [$provider, $provider.'_properties', $provider.'_inspection'])->delete();
        });
        SecurityAudit::record($request, 'integration.disconnected', ['provider' => $provider]);

        return back()->with('status', 'Local credentials and snapshots removed. Revoke the token at the provider to invalidate other copies. / تم حذف الربط والنتائج محليًا؛ ألغِ الرمز من المزود لإبطال نسخه الأخرى.');
    }
}
