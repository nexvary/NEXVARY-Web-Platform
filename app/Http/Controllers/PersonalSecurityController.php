<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\PersonalArchive;
use App\Support\PersonalCatalog;
use App\Support\PersonalChannel;
use App\Support\PersonalRelease;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;

final class PersonalSecurityController
{
    public function security(Request $request)
    {
        $data = $request->validate(['current_password' => 'required|current_password:web', 'action' => 'required|in:enable,confirm,disable,unlock,sessions,backup,rotate,update,check-release,stage-release', 'code' => 'nullable|digits:6|required_if:action,confirm']);
        $user = $request->user();
        $request->session()->put('auth.password_confirmed_at', time());
        switch ($data['action']) {
            case 'enable':
                abort_if($user->hasEnabledTwoFactorAuthentication(), 409);
                app(EnableTwoFactorAuthentication::class)($user);

                return back()->with('setup', true);
            case 'confirm':
                abort_if($user->hasEnabledTwoFactorAuthentication(), 409);
                app(ConfirmTwoFactorAuthentication::class)($user, $data['code']);

                return back()->with('show_codes', true);
            case 'check-release':
            case 'stage-release':
                $stage = $data['action'] === 'stage-release';
                $digest = $stage ? $request->validate(['digest' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D']])['digest'] : null;
                try {
                    $offer = (new PersonalChannel)->check(dirname(base_path()), PersonalRelease::VERSION, $stage, $digest);
                } catch (\Throwable $error) {
                    return back()->withErrors(['version' => PersonalRelease::reason($error->getMessage(), app()->isLocale('ar'))])->with('channelStatus', 'failed');
                }

                return back()->with('channelStatus', $offer ? ($stage ? 'staged' : 'available') : 'current')->with('personalOffer', $offer);
            case 'update':
                $version = $request->validate(['version' => 'required|string|max:40'])['version'];
                try {
                    $release = PersonalRelease::verify(dirname(base_path()), $version, PersonalRelease::VERSION);
                } catch (\Throwable $e) {
                    return back()->withErrors(['version' => PersonalRelease::reason($e->getMessage(), app()->isLocale('ar'))]);
                }
                abort_unless(Storage::disk('local')->put('update-request.json', json_encode(['version' => $version, 'sha256' => $release['sha256'], 'owner' => $user->id], JSON_THROW_ON_ERROR)), 500);
                break;
            case 'rotate':
                abort_unless($user->hasEnabledTwoFactorAuthentication(), 409);
                app(GenerateNewRecoveryCodes::class)($user);

                return back()->with('show_codes', true);
            case 'disable':
                app(DisableTwoFactorAuthentication::class)($user);
                break;
            case 'sessions':
                abort_unless(config('session.driver') === 'database', 422);
                DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
                $user->setRememberToken(Str::random(60));
                $user->save();
                break;
            case 'backup':
                $archive = PersonalArchive::snapshot();

                return Storage::disk('local')->download($archive);
        }

        return back()->with('saved', true);
    }

    public function account(Request $request)
    {
        $data = $request->validate(['current_password' => 'required|current_password:web', 'id' => 'nullable|integer|exists:users,id',
            'role' => 'required|in:contributor,disabled', 'name' => 'required_without:id|nullable|string|max:100',
            'email' => 'required_without:id|nullable|email|max:200|unique:users,email',
            'password' => 'required_without:id|nullable|string|min:16|max:72|confirmed']);
        DB::transaction(function () use ($data) {
            if (isset($data['id'])) {
                $user = User::lockForUpdate()->findOrFail($data['id']);
                abort_unless(in_array($user->role, ['contributor', 'disabled'], true), 403);
                $user->setRememberToken(Str::random(60));
                DB::table('sessions')->where('user_id', $user->id)->delete();
            } else {
                $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'email_verified_at' => now()]);
            }
            $user->role = $data['role'];
            $user->is_admin = $data['role'] === 'contributor';
            $user->save();
        });

        return back()->with('saved', true);
    }

    public function contribute(Request $request)
    {
        abort_unless($request->user()->role === 'contributor', 403);
        if ($request->isMethod('post')) {
            $data = $request->validate(['kind' => ['required', Rule::in(['projects', 'research', 'achievements'])], 'locale' => 'required|in:en,ar',
                'title' => 'required|string|max:180', 'summary' => 'required|string|max:2000', 'body' => 'nullable|string|max:6000']);
            $prefix = match ($data['kind']) {
                'research' => 'research.','projects' => 'me.projects.',default => 'me.achievements.AM-'.date('Y').'-'
            };
            PersonalCatalog::write($prefix.Str::uuid(), [$data['locale'] => $request->only('title', 'summary', 'body')], 'draft', 100, false);

            return back()->with('saved', true);
        }
        if ($request->header('X-Inertia')) {
            return Inertia::location(route('admin.dashboard'));
        }

        return view('personal.contribute');
    }
}
