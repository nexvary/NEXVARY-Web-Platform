<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\PersonalCatalog as Catalog;
use App\Support\PersonalMetadata;
use App\Support\PersonalRepositories;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

final class PersonalAdminController
{
    public function index(Request $request)
    {
        if ($request->header('X-Inertia')) {
            return Inertia::location(route('admin.dashboard'));
        }
        $request->validate(['edit' => 'nullable|string|max:120', 'kind' => 'nullable|string|max:40']);
        $groups = Catalog::records(false);
        $edit = $groups->get($request->query('edit', ''), collect());
        if ($edit->isEmpty() && ! $request->filled('edit') && in_array($request->query('kind', 'site'), ['site', 'about'], true)) {
            $edit = $groups->get($request->query('kind', 'site') === 'site' ? 'me.site.home' : 'me.about.bio', collect());
        }
        $kind = $edit->first()['kind'] ?? $request->query('kind', 'site');
        abort_unless(array_key_exists($kind, config('portfolio.types')), 404);
        $history = DB::table('personal_revisions')->orderByDesc('id')->limit(60)->get();
        $messages = DB::table('contact_requests')->latest('id')->paginate(20);
        $media = DB::table('content_blocks')->where('key', 'like', 'asset.%')->latest('id')->get();
        $events = DB::table('security_audit_events')->latest('id')->limit(20)->get();

        return view('personal.admin', compact('groups', 'edit', 'kind', 'history', 'messages', 'media', 'events'));
    }

    public function repository(Request $request)
    {
        if (! $request->filled('repository')) {
            $page = (int) ($request->validate(['page' => 'nullable|integer|min:1|max:100'])['page'] ?? 1);

            return redirect()->route('admin.dashboard', ['kind' => 'projects'])->with([
                'repositories' => PersonalRepositories::choices($page), 'repo_page' => $page,
            ]);
        }
        $name = $request->validate(['repository' => 'required|string|regex:/^[a-zA-Z0-9_-][a-zA-Z0-9._-]{0,99}$/D'])['repository'];
        $draft = PersonalRepositories::draft($name);
        // A keyed identifier reconnects a private selection without publishing its name.
        $key = 'me.projects.review-'.substr(hash_hmac('sha256', strtolower($name), config('app.key')), 0, 32);
        if (DB::table('content_blocks')->where('key', $key)->exists()) {
            return redirect()->route('admin.dashboard', ['edit' => $key]);
        }
        Catalog::write($key, [app()->getLocale() => $draft], 'draft', 100, false);

        return redirect()->route('admin.dashboard', ['edit' => $key]);
    }

    public function preview(Request $request)
    {
        $request->validate(['preview' => 'required|in:ar,en']);

        return $this->save($request);
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(config('portfolio.types')))],
            'slug' => 'nullable|regex:/^[a-zA-Z0-9-]{1,80}$/D', 'position' => 'required|integer|between:0,9999',
            'status' => 'required|in:draft,published,archived,deleted', 'original' => 'nullable|string|max:120',
            'featured' => 'nullable|boolean',
        ]);
        $kind = $data['kind'];
        $slug = $data['slug'] ?? null;
        if ($kind === 'achievements' && empty($data['original'])) {
            $slug = 'AM-'.date('Y').'-'.strtoupper(Str::random(12));
        }
        abort_unless($slug, 422);
        $key = ($kind === 'research' ? '' : 'me.').$kind.'.'.$slug;
        abort_if(($kind === 'site' && $slug !== 'home') || ($kind === 'about' && $slug !== 'bio'), 422);
        $exists = DB::table('content_blocks')->where('key', $key)->exists();
        if (($exists && ($data['original'] ?? '') !== $key) || (! $exists && ! empty($data['original']))) {
            throw ValidationException::withMessages(['slug' => app()->isLocale('ar') ? 'اختر معرّف رابط غير مستخدم.' : 'Choose a unique slug.']);
        }
        $translations = [];
        foreach (['en', 'ar'] as $lang) {
            $rules = [];
            foreach (Catalog::fields($kind) as $field) {
                $rules[$field] = match (true) {
                    in_array($field, config('portfolio.urls')) => 'nullable|string|url:https|max:500',
                    in_array($field, config('portfolio.files')) => 'nullable|string|regex:/^[a-f0-9]{64}$/D',
                    config("portfolio.options.$field") !== null => ['nullable', Rule::in(config("portfolio.options.$field"))],
                    $field === 'parent' => 'nullable|regex:/^[a-zA-Z0-9-]{1,80}$/D',
                    $field === 'publish_at' => 'nullable|date_format:Y-m-d\TH:i',
                    $field === 'phone' => ['nullable', 'regex:/^\+[1-9][0-9 ]{6,20}$/D'],
                    $field === 'contact_email' => 'nullable|email|max:254',
                    $field === 'symbol' => 'nullable|string|max:16',
                    $field === 'reactor' => ['nullable', 'regex:/^(photo|[a-f0-9]{64})$/D'],
                    in_array($field, ['accent', 'ink']) => 'nullable|regex:/^#[0-9A-Fa-f]{6}$/D',
                    $field === 'theme_position' => 'nullable|integer|between:1,6',
                    $field === 'limit' => 'nullable|integer|between:1,20',
                    $field === 'seo_title' => 'nullable|string|max:70',
                    $field === 'seo_description' => 'nullable|string|max:180',
                    str_starts_with($field, 'nav_') => 'nullable|string|max:60',
                    $field === 'title' => 'nullable|string|max:180',
                    in_array($field, ['start', 'date', 'expiry', 'reviewed']) => 'nullable|date_format:Y-m-d',
                    default => 'nullable|string|max:8000',
                };
            }
            $translations[$lang] = validator($request->array($lang), $rules)->validate();
            foreach (config('portfolio.orders') as $order => $allowed) {
                if (! empty($translations[$lang][$order]) && array_diff(explode(',', $translations[$lang][$order]), $allowed)) {
                    throw ValidationException::withMessages([$order => app()->isLocale('ar') ? 'ترتيب غير صالح.' : 'Invalid order.']);
                }
            }
            $pictures = array_unique(array_filter(explode(',', $translations[$lang]['gallery'] ?? '')));
            if ($pictures) {
                $valid = DB::table('content_blocks')->where('is_published', true)->whereIn('key', array_map(fn ($h) => 'asset.'.$h, $pictures))->get();
                abort_unless(count($pictures) <= 30 && count($pictures) === $valid->count() && $valid->every(fn ($f) => str_starts_with(json_decode($f->body)->mime, 'image/')), 422);
                $translations[$lang]['gallery'] = implode(',', $pictures);
            }
            foreach (array_merge(config('portfolio.files'), ['reactor']) as $field) {
                $hash = $translations[$lang][$field] ?? null;
                if (! $hash || ($field === 'reactor' && $hash === 'photo')) {
                    continue;
                }
                $asset = DB::table('content_blocks')->where('key', 'asset.'.$hash)->where('is_published', true)->first();
                $mime = $asset ? json_decode($asset->body, true)['mime'] : '';
                if (! $asset || ($field === 'clip' && $mime !== 'video/mp4') || (in_array($field, ['cover', 'seal', 'product_logo', 'lab', 'reactor', 'logo', 'portrait']) && ! str_starts_with($mime, 'image/')) || (in_array($field, ['pdf', 'cv', 'dossier']) && $mime !== 'application/pdf')) {
                    throw ValidationException::withMessages([$field => app()->isLocale('ar') ? 'اختر ملفًا عامًا بالنوع المناسب.' : 'Select a public asset of the correct type.']);
                }
            }
            if (strlen(json_encode($translations[$lang])) > 58000) {
                throw ValidationException::withMessages([$lang => app()->isLocale('ar') ? 'المحتوى أكبر من السعة المسموحة.' : 'Content exceeds storage limit.']);
            }
        }
        if ($kind === 'news') {
            $times = array_unique(array_filter(array_column($translations, 'publish_at')));
            if (count($times) > 1) {
                throw ValidationException::withMessages(['publish_at' => 'Use a single UTC time / وحّد موعد النشر']);
            }
            foreach (array_keys($translations) as $locale) {
                if ($times) {
                    $translations[$locale]['publish_at'] = reset($times);
                }
            }
        }
        foreach ($translations as $entry) {
            if (empty($entry['title']) || $data['status'] !== 'published') {
                continue;
            }
            if ($kind === 'news') {
                validator($entry, ['summary' => 'required', 'body' => 'required', 'url' => 'required', 'date' => 'required',
                    'keywords' => 'required', 'source' => 'required', 'topic' => 'required', 'cover' => 'required_without:illustration'])->validate();
                foreach (['topic', 'source'] as $field) {
                    if (! Catalog::records(true, ["me.{$field}s.".$entry[$field]])->count()) {
                        throw ValidationException::withMessages([$field => 'Select a published record / اختر سجلًا منشورًا']);
                    }
                }
            }
            if ($kind === 'memberships') {
                validator($entry, ['profile' => ($entry['standing'] ?? '') === 'Self-Declared' ? 'nullable' : 'required', 'url' => 'required', 'standing' => 'required', 'classification' => 'required', 'institution' => 'required'])->validate();
                $fixed = ['orcid' => 'Research identity', 'researcherid' => 'Research identity', 'indico' => 'External account', 'ieee-sight' => 'External account', 'region' => 'Scientific role', 'zenodo' => 'Scientific role'];
                if (($fixed[$slug] ?? $entry['classification']) !== $entry['classification']) {
                    throw ValidationException::withMessages(['classification' => 'Check identity type / راجع نوع الصفة']);
                }
            }
            if ($kind === 'research' && ! empty($entry['doi'])) {
                $doi = Catalog::concept($entry['doi']);
                if (Catalog::records(false)->except($key)->flatten(1)->contains(fn ($r) => Catalog::concept($r['doi'] ?? '') === $doi)) {
                    throw ValidationException::withMessages(['doi' => 'DOI already recorded / المعرّف مسجل بالفعل']);
                }
            }
        }
        if ($kind === 'achievements') {
            foreach (['verification', 'expiry', 'reviewed', 'date'] as $field) {
                $values = array_unique(array_filter(array_column($translations, $field)));
                if (count($values) > 1) {
                    throw ValidationException::withMessages([$field => app()->isLocale('ar') ? 'يجب أن تتطابق حالة التحقق والتواريخ في اللغتين.' : 'Verification status and dates must agree in both languages.']);
                }
                foreach (['en', 'ar'] as $lang) {
                    if ($values && filled($translations[$lang]['title'] ?? null)) {
                        $translations[$lang][$field] = reset($values);
                    }
                }
            }
        }
        if ($kind === 'nodes' && $data['status'] !== 'deleted') {
            $nodes = Catalog::records(false);
            foreach ($translations as $locale => $node) {
                $parent = $node['parent'] ?? null;
                $seen = [$slug => true];
                while ($parent !== null) {
                    $group = $nodes->get('me.nodes.'.$parent);
                    if (! $group || isset($seen[$parent])) {
                        throw ValidationException::withMessages(['parent' => 'Invalid tree path / مسار غير صالح']);
                    }
                    $seen[$parent] = true;
                    $parent = ($group->get($locale) ?? $group->first())['parent'] ?? null;
                }
            }
        }
        if (blank($translations['en']['title'] ?? '') && blank($translations['ar']['title'] ?? '')) {
            throw ValidationException::withMessages(['title' => app()->isLocale('ar') ? 'أدخل عنوانًا بلغة واحدة على الأقل.' : 'Enter at least one title.']);
        }
        if (in_array($request->input('preview'), ['en', 'ar'], true)) {
            $lang = $request->input('preview');
            app()->setLocale($lang);
            $rows = Catalog::localized(Catalog::records());
            $item = array_filter($translations[$lang], fn ($v) => filled($v)) + compact('key', 'kind', 'slug') + ['locale' => $lang, 'featured' => $request->boolean('featured')];
            if (empty($item['title'])) {
                throw ValidationException::withMessages(['title' => $lang === 'ar' ? 'أدخل العنوان العربي للمعاينة.' : 'Enter an English title to preview.']);
            }
            $rows[$key] = $item;
            $site = $rows['me.site.home'] ?? [];
            $bio = $rows['me.about.bio'] ?? [];
            $items = $kind === 'portfolio' ? $rows->whereIn('kind', ['projects', 'research', 'achievements', 'areas'])->only(array_map('trim', explode(',', $item['selection'] ?? ''))) : collect();
            $preview = $request->validate(['size' => 'nullable|in:desktop,tablet,mobile', 'theme' => 'nullable|in:dark,light']);
            $section = match ($kind) {
                'nodes' => 'achievements','site' => 'home','research' => 'publications','achievements' => 'verify',default => $kind,
            };

            if ($kind === 'nodes') {
                $item = null;
            }

            return view('personal.page', compact('section', 'site', 'bio', 'rows', 'item', 'items', 'kind', 'preview'));
        }
        Catalog::write($key, $translations, $data['status'], (int) $data['position'], $request->boolean('featured'));

        return redirect()->route('admin.dashboard', ['kind' => $kind])->with('saved', true);
    }

    public function batch(Request $request)
    {
        $data = $request->validate([
            'keys' => 'required|array|min:1|max:100',
            'keys.*' => 'string|distinct|max:120',
            'operation' => 'required|in:reorder,draft,archived',
        ]);
        DB::transaction(function () use ($data) {
            $groups = Catalog::records(false);
            foreach ($data['keys'] as $index => $key) {
                abort_unless($groups->has($key), 422);
                $group = $groups[$key];
                $first = $group->first();
                $reorder = $data['operation'] === 'reorder';
                $translations = $group->map(fn ($row) => array_intersect_key($row, array_flip(Catalog::fields($row['kind']))));
                Catalog::write($key, $translations->all(), $reorder ? $first['status'] : $data['operation'], $reorder ? $index + 1 : $first['position'], $first['featured']);
            }
        });

        return back()->with('saved', true);
    }

    public function restore(int $id)
    {
        $revision = DB::table('personal_revisions')->find($id);
        abort_unless($revision, 404);
        $translations = [];
        foreach (json_decode($revision->body, true, flags: JSON_THROW_ON_ERROR) as $old) {
            $body = json_decode($old['body'], true);
            $translations[$old['locale']] = ['title' => $old['title']] + $body;
        }
        Catalog::write($revision->title, $translations, 'draft', $body['position'], $body['featured']);

        return redirect()->route('admin.dashboard', ['edit' => $revision->title]);
    }

    public function upload(Request $request)
    {
        $data = $request->validate(['assets' => 'required|array|max:10', 'assets.*' => 'required|file|max:20480|mimetypes:image/jpeg,image/png,image/webp,application/pdf,video/mp4',
            'alt_en' => 'nullable|string|max:180', 'alt_ar' => 'nullable|string|max:180', 'folder' => 'nullable|string|max:80', 'public' => 'nullable|boolean']);
        foreach ($data['assets'] as $file) {
            $hash = hash_file('sha256', $file->getRealPath());
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
            abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf', 'video/mp4'], true), 422);
            if (str_starts_with($mime, 'image/')) {
                $size = getimagesize($file->getRealPath());
                abort_unless($size && $size[0] * $size[1] <= 16000000, 422);
            }
            if (DB::table('content_blocks')->where('key', 'asset.'.$hash)->exists()) {
                continue;
            }
            abort_unless($file->storeAs('personal', $hash, 'local'), 500);
            DB::table('content_blocks')->insert(['key' => 'asset.'.$hash, 'locale' => 'en', 'title' => Str::limit($file->getClientOriginalName(), 150),
                'body' => json_encode(compact('mime') + $request->only('alt_en', 'alt_ar', 'folder'), JSON_THROW_ON_ERROR),
                'is_published' => $request->boolean('public'), 'created_at' => now(), 'updated_at' => now()]);
        }

        return back()->with('saved', true);
    }

    public function file(Request $request, string $hash)
    {
        $row = DB::table('content_blocks')->where('key', 'asset.'.$hash)->first();
        abort_unless($row && ($row->is_published || $request->user()?->can('personal-owner')), 404);
        $mime = json_decode($row->body, true)['mime'];

        if ($request->has('thumb') && str_starts_with($mime, 'image/') && function_exists('imagewebp')) {
            $image = @imagecreatefromstring(Storage::disk('local')->get('personal/'.$hash));
            abort_unless($image, 422);
            $side = min(imagesx($image), imagesy($image));
            $square = imagecrop($image, ['x' => (int) ((imagesx($image) - $side) / 2), 'y' => (int) ((imagesy($image) - $side) / 2), 'width' => $side, 'height' => $side]);
            $thumb = imagescale($square, min(240, $side));

            return response()->stream(fn () => imagewebp($thumb, null, 82), 200, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store']);
        }

        return Storage::disk('local')->response('personal/'.$hash, $hash.'.'.explode('/', $mime)[1],
            ['Content-Type' => $mime, 'Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex'], $request->has('download') ? 'attachment' : 'inline');
    }

    public function reply(Request $request, int $id)
    {
        abort_unless(config('mail.default') === 'smtp', 403);
        $data = $request->validate(['reply' => 'required|string|max:5000']);
        $row = DB::table('contact_requests')->find($id);
        abort_unless($row, 404);
        Mail::raw($data['reply'], fn ($mail) => $mail->to($row->email)->subject('Re: Nexvary collaboration'));
        DB::table('contact_requests')->where('id', $id)->update(['status' => 'replied', 'updated_at' => now()]);

        return back()->with('saved', true);
    }

    public function lookup(Request $request)
    {
        $id = $request->validate(['identifier' => 'required|string|max:150'])['identifier'];
        try {
            $rows = PersonalMetadata::lookup($id);
            if (count($rows) > 1) {
                return redirect()->route('admin.dashboard', ['kind' => 'research'])->with('choices', $rows);
            }
            if ($rows) {
                $fields = array_map(fn ($value) => is_string($value) ? Str::limit($value, 7900) : null, $rows[0]);

                return redirect()->route('admin.dashboard', ['kind' => 'research'])->withInput(['en' => $fields]);
            }
        } catch (HttpClientException|\LengthException) {
            // Do not persist remote diagnostics or data on a failed import.
        }

        return back()->withErrors(['identifier' => app()->isLocale('ar') ? 'تعذّر جلب البيانات.' : 'Metadata unavailable.']);
    }
}
