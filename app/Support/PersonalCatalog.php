<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\ResearchPublication;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PersonalCatalog
{
    public static function concept(string $doi): string
    {
        $doi = strtolower(trim($doi));

        return config('personal-dois')[$doi] ?? $doi;
    }

    public static function fields(string $kind): array
    {
        $extra = config("portfolio.types.$kind.2");
        abort_if($extra === null, 404);

        return explode(' ', trim("title summary body cover url seo_title seo_description $extra"));
    }

    public static function records(bool $public = true, ?array $keys = null): Collection
    {
        $blocks = DB::table('content_blocks')->where('key', 'like', 'me.%')
            ->when($keys !== null, fn ($q) => $q->whereIn('key', $keys))->when($public, fn ($q) => $q->where('is_published', true))->get();
        $research = $public ? ResearchPublication::visible() : ResearchPublication::query();

        if ($keys !== null) {
            $research->whereIn('key', $keys);
        }

        return $blocks->concat($research->get())->map(function ($row) {
            $data = is_array($row->body) ? $row->body : json_decode($row->body, true);
            [$kind,$slug] = explode('.', Str::after($row->key, 'me.'), 2) + [1 => ''];

            return ['key' => $row->key, 'kind' => $kind, 'slug' => $slug, 'locale' => $row->locale, 'title' => $row->title] + ($data ?? []);
        })->filter(fn ($r) => isset($r['position']) && config('portfolio.types.'.$r['kind']))
            ->filter(fn ($r) => ! $public || empty($r['publish_at']) || $r['publish_at'] <= now('UTC')->format('Y-m-d\TH:i'))
            ->sortBy('position')->groupBy('key')->map(fn ($rows) => $rows->keyBy('locale'));
    }

    // Return only the keys for one page, then hydrate both published translations.
    public static function search(array $filters, bool $papers)
    {
        $query = DB::table('content_blocks')->where('is_published', true)
            ->where(function ($q) use ($papers) {
                $q->where('key', 'like', 'research.%');
                if (! $papers) {
                    foreach (['areas', 'projects', 'achievements', 'news', 'memberships'] as $kind) {
                        $q->orWhere('key', 'like', "me.$kind.%");
                    }
                }
            });
        $extract = fn ($field) => DB::getDriverName() === 'sqlite'
            ? "json_extract(body, '$.$field')" : "json_unquote(json_extract(body, '$.$field'))";
        $query->where(fn ($q) => $q->whereRaw($extract('publish_at').' IS NULL')
            ->orWhereRaw($extract('publish_at').' <= ?', [now('UTC')->format('Y-m-d\TH:i')]));
        foreach (['from' => '>=', 'until' => '<='] as $field => $op) {
            if (filled($filters[$field] ?? null)) {
                $query->whereRaw($extract('date')." $op ?", [$filters[$field]]);
            }
        }
        if (filled($filters['language'] ?? null)) {
            $query->where('locale', $filters['language']);
        }
        if (filled($filters['year'] ?? null)) {
            $query->whereRaw($extract('date').' LIKE ?', [$filters['year'].'%']);
        }
        if (filled($filters['category'] ?? null)) {
            $query->where(fn ($q) => $q->whereRaw($extract('category').' = ?', [$filters['category']])
                ->orWhereRaw($extract('secondary').' = ?', [$filters['category']]));
        }
        if (filled($filters['q'] ?? null)) {
            $query->where(function ($q) use ($filters, $extract) {
                foreach (['title', 'summary', 'abstract', 'keywords', 'authors', 'body', 'doi'] as $field) {
                    $column = $field === 'title' ? 'title' : $extract($field);
                    $q->orWhereRaw("instr(lower($column),lower(?)) > 0", [$filters['q']]);
                }
            });
        }

        return $query->select('key')->groupBy('key')->orderBy('key')->simplePaginate(20)->withQueryString();
    }

    public static function localized(Collection $groups): Collection
    {
        return $groups->map(fn ($rows) => $rows->get(app()->getLocale()) ?? $rows->first());
    }

    public static function write(string $key, array $translations, string $status, int $position, bool $featured): void
    {
        DB::transaction(function () use ($key, $translations, $status, $position, $featured) {
            $old = DB::table('content_blocks')->where('key', $key)->lockForUpdate()->get();
            if ($old->isNotEmpty()) {
                DB::table('personal_revisions')->insert(['title' => $key,
                    'body' => json_encode($old, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
            }
            DB::table('content_blocks')->where('key', $key)->delete();
            if ($status === 'deleted') {
                return;
            }
            foreach ($translations as $locale => $data) {
                if (blank($data['title'] ?? null)) {
                    continue;
                }
                $data = array_filter($data, fn ($v) => filled($v));
                $title = $data['title'];
                unset($data['title']);
                $body = compact('position', 'featured', 'status') + $data;
                $live = $status === 'published' && ! str_starts_with($key, 'me.portfolio.');
                if (str_starts_with($key, ResearchPublication::PREFIX)) {
                    $paper = new ResearchPublication;
                    $paper->slug = Str::after($key, ResearchPublication::PREFIX);
                    $paper->locale = $locale;
                    $paper->title = $title;
                    $paper->body = $body;
                    $paper->status = $status;
                    $paper->published_at = $live ? now() : null;
                    $paper->save();
                } else {
                    DB::table('content_blocks')->insert(compact('key', 'locale', 'title') + [
                        'body' => json_encode($body, JSON_THROW_ON_ERROR), 'is_published' => $live, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        });
    }

    public static function extendCollection(): void
    {
        $entries = json_decode(file_get_contents(database_path('personal/collection.json')), true, 16, JSON_THROW_ON_ERROR);
        foreach ($entries as $key => $entry) {
            if (! DB::table('content_blocks')->where('key', $key)->exists()
                && ! DB::table('personal_revisions')->where('title', $key)->exists()) {
                self::write($key, $entry['translations'], 'published', $entry['position'], false);
            }
        }
    }

    public static function extendStudio(): void
    {
        $entries = json_decode(file_get_contents(database_path('personal/rc63.json')), true, 16, JSON_THROW_ON_ERROR);
        foreach ($entries as $key => $entry) {
            if (! DB::table('content_blocks')->where('key', $key)->exists()
                && ! DB::table('personal_revisions')->where('title', $key)->exists()) {
                self::write($key, $entry['translations'], $entry['status'], $entry['position'], false);
            }
        }
        $details = json_decode(file_get_contents(database_path('personal/project-details.json')), true, 16, JSON_THROW_ON_ERROR);
        $details['research.zenodo-24525493'] = array_fill_keys(['en', 'ar'], ['secondary' => 'fusion']);
        $stock = json_decode(file_get_contents(database_path('personal/showcase.json')), true, 16, JSON_THROW_ON_ERROR)
            + json_decode(file_get_contents(database_path('personal/collection.json')), true, 16, JSON_THROW_ON_ERROR);
        foreach (DB::table('content_blocks')->whereIn('key', ['me.site.home', ...array_keys($details)])->lockForUpdate()->get() as $row) {
            $data = $old = json_decode($row->body, true, 16, JSON_THROW_ON_ERROR);
            if ($row->key === 'me.site.home') {
                if (! empty($data['menu'])) {
                    $data['menu'] = implode(',', array_unique([...explode(',', $data['menu']), 'news', 'memberships']));
                }
            } elseif (($stock[$row->key]['translations'][$row->locale]['title'] ?? null) === $row->title
                && ! DB::table('personal_revisions')->where('title', $row->key)->exists()) {
                $data += $details[$row->key][$row->locale];
            }
            if ($old !== $data) {
                DB::table('content_blocks')->where('id', $row->id)->update(['body' => json_encode($data, JSON_THROW_ON_ERROR)]);
            }
        }
    }

    // Owner-approved public statements; never overwrite a revised or removed record.
    public static function extendOwnerIdentities(): void
    {
        $entries = json_decode(file_get_contents(database_path('personal/rc64-identities.json')), true, 16, JSON_THROW_ON_ERROR);
        $previous = json_decode(file_get_contents(database_path('personal/rc63.json')), true, 16, JSON_THROW_ON_ERROR);
        foreach ($entries as $key => $entry) {
            if (DB::table('personal_revisions')->where('title', $key)->exists()) {
                continue;
            }
            $rows = DB::table('content_blocks')->where('key', $key)->lockForUpdate()->get();
            if ($rows->isNotEmpty()) {
                $stock = $previous[$key] ?? null;
                if (! $stock || $stock['status'] !== 'draft' || $rows->count() !== count($stock['translations'])) {
                    continue;
                }
                foreach ($rows as $row) {
                    $original = $stock['translations'][$row->locale] ?? [];
                    $body = json_decode($row->body, true, 16, JSON_THROW_ON_ERROR);
                    if ($row->is_published || ($original['title'] ?? null) !== $row->title
                        || $body != (['position' => $stock['position'], 'featured' => false, 'status' => 'draft'] + array_diff_key($original, ['title' => true]))) {
                        continue 2;
                    }
                }
            }
            self::write($key, $entry['translations'], 'published', $entry['position'], false);
        }
    }

    public static function initialize(): void
    {
        $defaults = [
            'site.home' => ['Ahmed Mahmoud', 'أحمد محمود', 'Founder of Nexvary Inc.', 'مؤسس شركة Nexvary Inc.'],
            'about.bio' => ['About Me', 'نبذة عني', 'I am Ahmed Mahmoud, Founder of Nexvary Inc., an independent researcher and technology strategist with interests in software engineering, artificial intelligence, peaceful nuclear energy, technological sovereignty and sustainable development.', 'أنا أحمد محمود، مؤسس شركة Nexvary Inc. وباحث مستقل واستراتيجي تقني. تتركز اهتماماتي على هندسة البرمجيات والذكاء الاصطناعي والاستخدامات السلمية للطاقة النووية والسيادة التكنولوجية والتنمية المستدامة.'],
            'areas.nuclear' => ['Nuclear Energy', 'الطاقة النووية', 'Reactor safety, the fuel cycle and peaceful energy systems.', 'سلامة المفاعلات ودورة الوقود وتطبيقات الطاقة السلمية.'],
            'areas.ai' => ['Artificial Intelligence (AI)', 'الذكاء الاصطناعي', 'AI applications for research and scientific modeling.', 'تطبيقات الذكاء الاصطناعي في البحث والنمذجة العلمية.'],
            'areas.water' => ['Water Security', 'الأمن المائي', 'Technology and policy for resilient water systems.', 'التقنيات والسياسات الداعمة لاستدامة موارد المياه.'],
            'areas.strategy' => ['Scientific Strategy', 'الاستراتيجية العلمية', 'Research planning, innovation ecosystems and science policy.', 'تخطيط البحوث ومنظومات الابتكار والسياسات العلمية.'],
            'areas.green' => ['Sustainability', 'الاستدامة', 'Clean energy, resource efficiency and environmental resilience.', 'الطاقة النظيفة وكفاءة الموارد والمرونة البيئية.'],
        ];
        $position = 0;
        foreach ($defaults as $id => [$en,$ar,$summary,$arabic]) {
            if (! DB::table('content_blocks')->where('key', 'me.'.$id)->exists()) {
                self::write('me.'.$id, ['en' => ['title' => $en, 'summary' => $summary], 'ar' => ['title' => $ar, 'summary' => $arabic]], 'published', ++$position, true);
            }
        }
        foreach (['projects' => ['NEXVARY CX Cloud', 'NEXVARY MR – Black Eagle', 'NEXVARY Design', 'NEXVARY MQ', 'NEXVARY Intelligence', 'NEXVARY Mail Center', 'NEXVARY DeskClock', 'NEXVARY Voice', 'P-Urban', 'Quran Intelligence'],
            'portfolio' => ['Bahrain', 'Turkiye', 'Global Talent', 'Research', 'Entrepreneurship'],
            'profiles' => ['ORCID', 'ResearcherID', 'Zenodo', 'GitHub', 'APS', 'IEEE SIGHT', 'Google Scholar', 'ResearchGate', 'LinkedIn', 'CERN Indico', 'Official Website', 'X']] as $kind => $names) {
            foreach ($names as $i => $title) {
                $key = "me.$kind.".Str::slug($title);
                if (! DB::table('content_blocks')->where('key', $key)->exists()) {
                    $draft = compact('title') + match ($title) {
                        'ORCID' => ['identifier' => '0009-0004-6718-2360', 'url' => 'https://orcid.org/0009-0004-6718-2360'],
                        'ResearcherID' => ['identifier' => 'ROA-2286-2026', 'url' => 'https://www.webofscience.com/wos/author/record/ROA-2286-2026'],
                        'Official Website' => ['url' => 'https://nexvary.com'],
                        default => [],
                    };
                    self::write($key, ['en' => $draft], 'draft', $i + 1, false);
                }
            }
        }
    }
}
