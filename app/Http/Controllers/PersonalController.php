<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\PersonalCatalog as Catalog;
use App\Support\PublicIndexing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class PersonalController
{
    public static function path(array $row): string
    {
        $kind = match ($row['kind']) {
            'areas' => 'research','research' => 'publications','achievements' => 'verify',default => $row['kind'],
        };

        return '/'.$kind.'/'.$row['slug'];
    }

    public function page(Request $request, string $section = 'home', ?string $slug = null)
    {
        $pager = null;
        $keys = null;
        if (in_array($section, ['search', 'publications']) && ! $slug) {
            $filters = $request->validate(['page' => 'sometimes|integer|min:1|max:1000000', 'q' => 'nullable|string|max:120', 'from' => 'nullable|date_format:Y-m-d', 'until' => 'nullable|date_format:Y-m-d', 'year' => 'nullable|digits:4', 'category' => 'nullable|string|max:90', 'language' => 'nullable|in:ar,en']);
            $pager = Catalog::search($filters, $section === 'publications');
            $matches = $pager->pluck('key')->all();
            $keys = array_merge($matches, ['me.site.home', 'me.about.bio'], DB::table('content_blocks')->where('key', 'like', 'me.areas.%')->where('is_published', true)->distinct()->limit(200)->pluck('key')->all());
        }
        $groups = Catalog::records(true, $keys);
        $rows = Catalog::localized($groups);
        $site = $rows['me.site.home'] ?? [];
        $bio = $rows['me.about.bio'] ?? [];
        $kind = match ($section) {
            'research' => 'areas','publications' => 'research','verify' => 'achievements',default => $section,
        };
        $items = $rows->where('kind', $kind);
        $item = $slug !== null ? $items->firstWhere('slug', $slug) : null;
        abort_if(($slug !== null && ! $item) || ($section === 'verify' && ! $item), 404);
        if ($section === 'about') {
            $item = $bio;
            $items = $rows->where('kind', 'timeline');
        } elseif ($item) {
            $items = $kind === 'areas' ? $rows->where('kind', 'research')->filter(fn ($r) => in_array($slug, [$r['category'] ?? '', $r['secondary'] ?? ''], true)) : collect();
        }
        if ($section === 'achievements' && ! $slug && $request->filled('credential')) {
            $items = $items->where('credential', $request->validate(['credential' => 'string|max:80'])['credential']);
        }
        if ($section === 'achievements' && ! $slug && $request->filled('type')) {
            $items = $items->where('type', $request->validate(['type' => 'string|max:120'])['type']);
        }
        if ($kind === 'news' && ! $item) {
            $items = $items->sortByDesc('date');
            foreach (['topic', 'source'] as $field) {
                if ($request->filled($field)) {
                    $items = $items->where($field, $request->validate([$field => 'string|max:80'])[$field]);
                }
            }
        }
        if ($item && in_array($kind, ['news', 'research'])) {
            $field = $kind === 'news' ? 'topic' : 'category';
            $items = $rows->where('kind', $kind)->except($item['key'])
                ->filter(fn ($r) => (isset($item[$field]) && ($r[$field] ?? '') === $item[$field])
                    || ($kind === 'news' && isset($item['source']) && ($r['source'] ?? '') === $item['source']))
                ->take(3);
        }
        if ($section === 'projects' && ! $slug && $request->filled('category')) {
            $filter = $request->validate(['category' => 'string|max:80'])['category'];
            $items = $items->filter(fn ($r) => in_array($filter, array_map('trim', explode(',', ($r['category'] ?? '').','.($r['platforms'] ?? ''))), true));
        }
        if ($pager) {
            $items = $rows->only($matches);
            if (! empty($filters['language'])) {
                $items = $items->map(fn ($r) => $groups[$r['key']][$filters['language']]);
            }
        }
        if ($request->isMethod('GET') && ! $request->user() && $section !== 'search') {
            $metric = ['day' => today()->toDateString(), 'section' => $section, 'locale' => app()->getLocale()];
            DB::table('personal_views')->insertOrIgnore($metric);
            DB::table('personal_views')->where($metric)->increment('views');
        }
        $versions = $item ? $groups->get($item['key'], collect()) : collect();

        return view('personal.page', compact('pager', 'versions', 'rows', 'site', 'bio', 'section', 'items', 'item', 'kind'));
    }

    public function portfolio(?string $slug = null)
    {
        $rows = Catalog::localized(Catalog::records());
        $site = $rows['me.site.home'] ?? [];
        $bio = $rows['me.about.bio'] ?? [];
        $items = Catalog::localized(Catalog::records(false))->where('kind', 'portfolio');
        $item = $slug !== null ? $items->firstWhere('slug', $slug) : null;
        abort_if($slug !== null && ! $item, 404);
        if ($item) {
            $items = $rows->whereIn('kind', ['research', 'projects', 'achievements', 'areas'])->only(array_map('trim', explode(',', $item['selection'] ?? '')));
        }

        return response()->view('personal.page', compact('rows', 'site', 'bio', 'items', 'item') + ['section' => 'portfolio', 'kind' => 'portfolio'])
            ->header('X-Robots-Tag', 'noindex, nofollow')->header('Cache-Control', 'private, no-store');
    }

    public function export(string $slug, string $format)
    {
        $paper = Catalog::localized(Catalog::records())->where('kind', 'research')->firstWhere('slug', $slug);
        abort_unless($paper, 404);
        [$bib, $ris] = self::references($paper);

        return response($format === 'bib' ? $bib : $ris)
            ->header('Content-Type', 'text/plain; charset=utf-8')->header('Content-Disposition', "attachment; filename=$slug.$format");
    }

    public static function references(array $paper): array
    {
        $bib = '@misc{'.$paper['slug'];
        $ris = "TY  - GEN\r\n";
        foreach (['title' => 'TI', 'authors' => 'AU', 'date' => 'DA', 'publisher' => 'PB', 'doi' => 'DO', 'url' => 'UR'] as $field => $tag) {
            if (isset($paper[$field])) {
                $value = str_replace(["\n", "\r", '\\', '{', '}', '%'], ' ', $paper[$field]);
                $bibValue = str_replace(['&', '_', '#'], ['\&', '\_', '\#'], $field === 'authors' ? str_replace(';', ' and ', $value) : $value);
                $bib .= ",\n  ".($field === 'authors' ? 'author' : $field).' = {'.$bibValue.'}';
                if ($field === 'authors') {
                    foreach (explode(';', $value) as $author) {
                        $ris .= 'AU  - '.trim($author)."\r\n";
                    }
                } else {
                    $ris .= "$tag  - $value\r\n";
                }
            }
        }

        return [$bib."\n}\n", $ris."ER  - \r\n"];
    }

    public function contact(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:255',
            'country' => 'nullable|string|max:100', 'company' => 'nullable|string|max:160', 'subject' => 'required|string|max:160',
            'reason' => ['required', Rule::in(array_keys(config('portfolio.reasons')))], 'message' => 'required|string|min:10|max:5000', 'website' => 'prohibited']);
        $data['message'] = $data['subject']."\n".$data['message'];
        unset($data['subject'],$data['website']);
        DB::table('contact_requests')->insert($data + ['locale' => app()->getLocale(), 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('sent', true);
    }

    public function robots()
    {
        $base = config('app.url');
        $rules = PublicIndexing::enabled() ? 'Disallow: /'.config('nexvary.admin_prefix')."\nDisallow: /".config('fortify.prefix')."\nDisallow: /portfolio\nDisallow: /search\nSitemap: $base/sitemap.xml" : 'Disallow: /';

        return response("User-agent: *\n$rules\n")->header('Content-Type', 'text/plain');
    }

    public function sitemap()
    {
        $paths = ['/', '/about', '/research', '/publications', '/projects', '/achievements', '/news', '/memberships', '/contact'];
        $xml = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach (['en', 'ar'] as $lang) {
            $links = $paths;
            foreach (Catalog::records() as $group) {
                if ($group->has($lang) && in_array($group[$lang]['kind'], ['areas', 'research', 'projects', 'achievements', 'profiles', 'news', 'memberships'])) {
                    $links[] = self::path($group[$lang]);
                }
            }
            foreach ($links as $path) {
                $xml .= '<url><loc>'.e(config('app.url').$path.'?lang='.$lang).'</loc></url>';
            }
        }

        return response($xml.'</urlset>')->header('Content-Type', 'application/xml');
    }
}
