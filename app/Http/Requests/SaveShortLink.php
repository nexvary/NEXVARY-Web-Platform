<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\ShortLink;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SaveShortLink extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'owner';
    }

    public function rules(): array
    {
        return [
            'slug' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'],
            'destination' => ['required', 'string', 'max:255', 'url:https'],
            'type' => ['required', 'integer', Rule::in([301, 302])],
            'active' => ['required', 'boolean'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $validator->errors()->has('slug')) {
                $slug = $this->string('slug')->toString();
                $candidate = Request::create($this->getSchemeAndHttpHost().'/'.$slug);
                $taken = ShortLink::query()->where('key', ShortLink::PREFIX.$slug);
                if ($this->route('link') instanceof ShortLink) {
                    $taken->whereKeyNot($this->route('link')->getKey());
                }

                if (self::reserved($slug) || collect(Route::getRoutes()->getRoutes())
                    ->contains(fn ($route): bool => ! $route->isFallback && $route->matches($candidate, false))) {
                    $validator->errors()->add('slug', __('redirects.reserved'));
                } elseif ($taken->exists()) {
                    $validator->errors()->add('slug', __('redirects.duplicate'));
                }
            }

            if (! $validator->errors()->has('destination') && ! $this->validDestination($this->string('destination')->toString())) {
                $validator->errors()->add('destination', __('redirects.destination'));
            }
        }];
    }

    public static function reserved(string $slug): bool
    {
        $prefixes = [
            config('nexvary.admin_prefix'), config('fortify.prefix'), 'api', 'assets', 'build', 'storage', 'up',
            'health', 'research', 'secure-control', 'secure-access', 'orcid', 'login', 'logout', 'register',
            ...config('nexvary.languages', []),
        ];

        return in_array($slug, array_map(fn ($prefix): string => strtolower(explode('/', trim((string) $prefix, '/'))[0]), $prefixes), true)
            || is_dir(public_path($slug)) || is_file(public_path($slug));
    }

    private function validDestination(string $destination): bool
    {
        if (preg_match('/[\x00-\x20\x7f]|\\\\|%(?:00|0a|0d|5c)/i', $destination)) {
            return false;
        }

        $parts = parse_url($destination);
        $host = strtolower(rtrim($parts['host'] ?? '', '.'));
        if (($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass'])
            || (isset($parts['port']) && $parts['port'] !== 443)
            || ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || ! preg_match('/\.(?:[a-z]{2,63}|xn--[a-z0-9-]+)$/D', $host)
            || preg_match('/\.(?:local|localhost|internal|test|invalid|example|onion|lan|home|corp|arpa)$/D', $host)) {
            return false;
        }

        $ownHosts = ['nexvary.com', $this->getHost(), parse_url((string) config('app.url'), PHP_URL_HOST)];

        foreach (array_filter($ownHosts) as $ownHost) {
            if ($host === strtolower($ownHost) || str_ends_with($host, '.'.strtolower($ownHost))) {
                return false;
            }
        }

        return true;
    }
}
