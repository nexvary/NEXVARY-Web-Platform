<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

final class PersonalRepositories
{
    // Never accept a URL, organization or credential from a browser.
    private static function get(string $path, array $query = []): array
    {
        $token = config('portfolio.github_token');
        try {
            $result = Http::acceptJson()->withoutRedirecting()->timeout(8)
                ->when($token, fn ($client) => $client->withToken($token))
                ->get('https://api.github.com/'.$path, $query);
            if ($result->ok() && is_array($result->json())) {
                return $result->json();
            }
        } catch (ConnectionException) {
            // Do not persist API errors or credentials in audit or flash data.
        }
        throw ValidationException::withMessages(['repository' => app()->isLocale('ar') ? 'تعذر التحقق من GitHub.' : 'GitHub verification failed.']);
    }

    public static function choices(int $page): array
    {
        $path = config('portfolio.github_token') ? 'user/repos' : 'users/nexvary/repos';
        $repos = self::get($path, ['per_page' => 100, 'page' => $page, 'sort' => 'updated']);

        return collect($repos)->filter(fn ($r) => strtolower($r['owner']['login'] ?? '') === 'nexvary')
            ->pluck('name')->sort()->values()->all();
    }

    public static function draft(string $name): array
    {
        $repo = self::get('repos/nexvary/'.$name);
        abort_unless(strtolower($repo['full_name'] ?? '') === strtolower('nexvary/'.$name), 422);
        // Private sources contribute no identifying fields, links or text.
        if (($repo['private'] ?? true) !== false || ($repo['visibility'] ?? '') !== 'public') {
            return ['title' => app()->isLocale('ar') ? 'مشروع قيد المراجعة' : 'Project under review'];
        }

        return ['title' => $repo['name'], 'summary' => $repo['description'] ?? '',
            'github' => 'https://github.com/'.$repo['full_name'], 'date' => substr($repo['pushed_at'] ?? '', 0, 10)];
    }
}
