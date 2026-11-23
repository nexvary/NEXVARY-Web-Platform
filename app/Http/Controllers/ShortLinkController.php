<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\SaveShortLink;
use App\Models\ShortLink;
use App\Support\SecurityAudit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class ShortLinkController
{
    public function index(): Response
    {
        $links = ShortLink::query()->latest('id')->get();

        return Inertia::render('admin/redirects', [
            'baseUrl' => rtrim((string) config('nexvary.social.website'), '/').'/',
            'links' => $links->map(fn (ShortLink $link): array => [
                'id' => $link->id,
                'slug' => $link->slug(),
                'destination' => $link->title,
                'type' => (int) $link->body['type'],
                'description' => $link->body['description'] ?? '',
                'active' => $link->is_published,
                'visits' => (int) ($link->body['visits'] ?? 0),
                'created' => $link->created_at->toISOString(),
                'updated' => $link->updated_at->toISOString(),
            ]),
        ]);
    }

    public function store(SaveShortLink $request): RedirectResponse
    {
        return $this->save($request, null);
    }

    public function update(SaveShortLink $request, ShortLink $link): RedirectResponse
    {
        return $this->save($request, $link);
    }

    public function status(Request $request, ShortLink $link): RedirectResponse
    {
        $active = $request->validate(['active' => ['required', 'boolean']])['active'];
        DB::transaction(function () use ($request, $link, $active): void {
            $record = ShortLink::query()->lockForUpdate()->findOrFail($link->id);
            $record->update(['is_published' => $active]);
            SecurityAudit::record($request, $active ? 'redirect.activated' : 'redirect.deactivated', ['slug' => $record->slug()]);
        }, 3);

        return back();
    }

    public function destroy(Request $request, ShortLink $link): RedirectResponse
    {
        DB::transaction(function () use ($request, $link): void {
            $record = ShortLink::query()->lockForUpdate()->findOrFail($link->id);
            $record->delete();
            SecurityAudit::record($request, 'redirect.deleted', ['slug' => $record->slug()]);
        }, 3);

        return back();
    }

    public function resolve(Request $request, string $redirectSlug): RedirectResponse
    {
        abort_if(strlen($redirectSlug) > 64 || SaveShortLink::reserved($redirectSlug) || ! Schema::hasTable('content_blocks'), 404);

        return DB::transaction(function () use ($request, $redirectSlug): RedirectResponse {
            $query = ShortLink::query()->where('key', ShortLink::PREFIX.$redirectSlug)->where('is_published', true);
            $link = ($request->isMethod('GET') ? $query->lockForUpdate() : $query)->firstOrFail();

            if ($request->isMethod('GET')) {
                $body = $link->body;
                $body['visits'] = (int) ($body['visits'] ?? 0) + 1;
                $link->timestamps = false;
                $link->update(['body' => $body]);
            }

            return redirect()->away($link->title, (int) $link->body['type'], ['Cache-Control' => 'no-store, private']);
        }, 3);
    }

    private function save(SaveShortLink $request, ?ShortLink $link): RedirectResponse
    {
        $data = $request->validated();

        try {
            DB::transaction(function () use ($request, $link, $data): void {
                $record = $link === null ? new ShortLink : ShortLink::query()->lockForUpdate()->findOrFail($link->id);
                $priorStatus = $record->is_published;
                $priorSlug = $record->exists ? $record->slug() : null;
                $record->fill([
                    'key' => ShortLink::PREFIX.$data['slug'],
                    'locale' => ShortLink::LOCALE,
                    'title' => $data['destination'],
                    'is_published' => $data['active'],
                    'body' => [
                        'type' => (int) $data['type'],
                        'description' => $data['description'] ?? '',
                        'visits' => $record->body['visits'] ?? 0,
                    ],
                ])->save();
                $metadata = ['slug' => $record->slug(), 'previous_slug' => $priorSlug];
                SecurityAudit::record($request, $link === null ? 'redirect.created' : 'redirect.updated', $metadata);
                if ($link !== null && $priorStatus !== $record->is_published) {
                    SecurityAudit::record($request, $record->is_published ? 'redirect.activated' : 'redirect.deactivated', $metadata);
                }
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => __('redirects.duplicate')]);
        }

        return back();
    }
}
