<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ResearchPublication;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ResearchController
{
    public function index(Request $request)
    {
        $validator = validator($request->query(), [
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', Rule::in(array_keys(ResearchPublication::CATEGORIES))],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'tag' => ['nullable', 'string', 'max:60'],
            'featured' => ['nullable', 'boolean'],
        ]);
        abort_if($validator->fails(), 422);
        $filters = $validator->validated();

        $publications = null;
        if (Schema::hasTable('content_blocks')) {
            $matches = ResearchPublication::visible()->where('locale', app()->getLocale())->get()
                ->filter(fn (ResearchPublication $publication): bool =>
                    (blank($filters['q'] ?? null) || mb_stripos($publication->title.' '.$publication->summary, $filters['q']) !== false)
                    && (blank($filters['category'] ?? null) || $publication->category === $filters['category'])
                    && (blank($filters['year'] ?? null) || $publication->published_at?->year === (int) $filters['year'])
                    && (blank($filters['tag'] ?? null) || in_array($filters['tag'], $publication->details['tags'] ?? [], true))
                    && (! ($filters['featured'] ?? false) || $publication->featured))
                ->sortByDesc(fn (ResearchPublication $publication) => [(bool) $publication->featured, $publication->published_at?->timestamp, $publication->id]);
            $page = Paginator::resolveCurrentPage();
            $publications = (new Paginator($matches->slice(($page - 1) * 12, 13)->values(), 12, $page, [
                'path' => $request->url(),
            ]))->withQueryString();
        }

        $products = Schema::hasTable('portfolio_apps')
            ? DB::table('portfolio_apps')->where('is_published', true)
                ->whereIn('slug', ['aeroradar', 'facelab'])->orderBy('name')->get(['slug', 'name'])
            : collect();

        return view('public.research.index', compact('publications', 'filters', 'products'));
    }

    public function show(string $slug)
    {
        abort_unless(ResearchPublication::corporate() && Schema::hasTable('content_blocks'), 404);
        $publication = ResearchPublication::visible()->where('key', ResearchPublication::PREFIX.$slug)->where('locale', app()->getLocale())->firstOrFail();
        $related = ResearchPublication::visible()->where('locale', $publication->locale)
            ->where('id', '!=', $publication->id)->get()
            ->where('category', $publication->category)->sortByDesc('published_at')->take(3);

        return view('public.research.show', compact('publication', 'related'));
    }

    public function manage(Request $request)
    {
        abort_unless(ResearchPublication::corporate() && Schema::hasTable('content_blocks'), 404);
        $publication = $request->filled('edit') ? ResearchPublication::findOrFail($request->integer('edit')) : null;
        $starter = $request->query('starter');
        if ($publication === null && is_string($starter) && in_array($starter, ['en', 'ar'], true)) {
            $publication = new ResearchPublication(config('research-starter.'.$starter));
        }
        $entries = ResearchPublication::latest('updated_at')->simplePaginate(25);

        return response()->view('admin.research', compact('entries', 'publication'))
            ->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function save(Request $request)
    {
        abort_unless(ResearchPublication::corporate() && Schema::hasTable('content_blocks'), 404);
        $publication = $request->filled('id') ? ResearchPublication::findOrFail($request->integer('id')) : new ResearchPublication;
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'],
            'locale' => ['required', Rule::in(['en', 'ar'])],
            'category' => ['required', Rule::in(array_keys(ResearchPublication::CATEGORIES))],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'featured' => ['sometimes', 'boolean'],
            'title' => ['required', 'string', 'max:200'],
            'summary' => ['required', 'string', 'max:1200'],
            'details' => ['required', 'array:subtitle,author,version,verified,body,methodology,findings,engineering,business,limitations'],
            'details.subtitle' => ['nullable', 'string', 'max:240'],
            'details.author' => ['required_if:status,published', 'nullable', 'string', 'max:120'],
            'details.version' => ['nullable', 'string', 'max:30'],
            'details.verified' => ['required_if:status,published', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'details.body' => ['required_if:status,published', 'nullable', 'string', 'max:40000'],
            ...array_fill_keys(array_map(fn ($key) => 'details.'.$key, ['methodology', 'findings', 'engineering', 'business', 'limitations']), ['nullable', 'string', 'max:8000']),
            'sources_text' => ['nullable', 'string', 'max:4096'],
            'tags_text' => ['nullable', 'string', 'max:300'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ]);
        $sources = array_values(array_filter(array_map('trim', explode("\n", $data['sources_text'] ?? ''))));
        validator(['sources' => $sources], [
            'sources' => ['array', 'max:30'],
            'sources.*' => ['required', 'url:https', 'max:500'],
        ])->validate();

        $duplicate = ResearchPublication::query()->where('key', ResearchPublication::PREFIX.$data['slug'])
            ->where('locale', $data['locale'])->when($publication->exists, fn ($query) => $query->whereKeyNot($publication->id))->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['slug' => 'This URL slug already exists for the selected language.']);
        }

        $cover = $publication->details['cover'] ?? null;
        $publication->fill(collect($data)->except(['details', 'sources_text', 'tags_text', 'cover'])->all());
        $publication->featured = $request->boolean('featured');
        $publication->details = [
            ...$data['details'], 'sources' => $sources, 'cover' => $cover,
            'tags' => array_values(array_unique(array_filter(array_map('trim', explode(',', $data['tags_text'] ?? ''))))),
        ];
        if ($publication->status === 'published' && $publication->published_at === null) {
            $publication->published_at = now();
        }
        // MySQL TEXT columns have a 65,535-byte limit.
        if (strlen((string) $publication->getAttributes()['body']) > 64000) {
            throw ValidationException::withMessages(['details.body' => 'The publication exceeds the storage limit.']);
        }
        if ($request->hasFile('cover')) {
            $cover = $request->file('cover')->store('research-covers', ['disk' => 'local']);
            abort_unless(is_string($cover), 500);
            $publication->details = [...$publication->details, 'cover' => $cover];
        }
        $publication->save();

        return redirect()->route('admin.research', ['edit' => $publication->id])->with('research_saved', true);
    }

    public function cover(string $slug)
    {
        abort_unless(ResearchPublication::corporate() && Schema::hasTable('content_blocks'), 404);
        $publication = ResearchPublication::visible()->where('key', ResearchPublication::PREFIX.$slug)->where('locale', app()->getLocale())->firstOrFail();
        $cover = $publication->details['cover'] ?? '';
        abort_unless(preg_match('~^research-covers/[A-Za-z0-9]+\\.(?:jpe?g|png|webp)$~D', $cover), 404);

        return Storage::disk('local')->response($cover, headers: ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
