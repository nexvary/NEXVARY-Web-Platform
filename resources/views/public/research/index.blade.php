@extends('public.layout')
@php
    use App\Models\ResearchPublication;
    use App\Support\PublicLocales;
    $ar = app()->isLocale('ar');
    $i = $ar ? 1 : 0;
    $title = $ar ? 'الأبحاث والاستخبارات التقنية' : 'NEXVARY Research & Intelligence';
    $intro = $ar
        ? 'ندرس التقنيات الناشئة وآثارها الهندسية والتجارية والتنظيمية. نوضح مصادر الأدلة ومنهجية التحقق وحدود كل نتيجة.'
        : 'We study emerging technologies and their engineering, business and regulatory implications. Our publications document sources, verification methods and limitations.';
@endphp
@section('title', $title)
@section('description', $intro)
@section('canonical', 'https://nexvary.com/research')
@section('content')
<main id="main-content" class="nc-section nc-research">
    <header class="nc-research-hero">
        <h1>{{ $title }}</h1>
        <p class="nc-lead">{{ $intro }}</p>
    </header>
    <h2>{{ $ar ? 'مجالات البحث' : 'Research categories' }}</h2>
    <div class="nc-grid">
        @foreach (ResearchPublication::CATEGORIES as $key => $category)
            <a class="nc-research-card" href="{{ route('corporate.research', ['category' => $key, ...($ar ? ['lang' => 'ar'] : [])]) }}">
                <span class="nc-research-photo nc-research-photo-{{ $key }}" aria-hidden="true"></span>
                <span>{{ $category[$i] }}</span>
            </a>
        @endforeach
    </div>
    <h2>{{ $ar ? 'مكتبة الأبحاث' : 'Research library' }}</h2>
    @if ($errors->any())
        <p role="alert">{{ $errors->first() }}</p>
    @endif
    <form method="get" action="{{ route('corporate.research') }}" class="nc-research-filters">
        @if ($ar)<input type="hidden" name="lang" value="ar">@endif
        <label>{{ $ar ? 'كلمات البحث' : 'Keywords' }}
            <input name="q" maxlength="120" value="{{ $filters['q'] ?? '' }}">
        </label>
        <label>{{ $ar ? 'الفئة' : 'Category' }}
            <select name="category">
                <option value="">{{ $ar ? 'جميع الفئات' : 'All categories' }}</option>
                @foreach (ResearchPublication::CATEGORIES as $key => $category)
                    <option value="{{ $key }}" @selected(($filters['category'] ?? '') === $key)>{{ $category[$i] }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ $ar ? 'سنة النشر' : 'Publication year' }}
            <input type="number" name="year" min="2000" max="2100" value="{{ $filters['year'] ?? '' }}">
        </label>
        <label>{{ $ar ? 'الوسم' : 'Tag' }}
            <input name="tag" maxlength="60" value="{{ $filters['tag'] ?? '' }}">
        </label>
        <label><input type="checkbox" name="featured" value="1" @checked($filters['featured'] ?? false)> {{ $ar ? 'الأبحاث المميزة فقط' : 'Featured only' }}</label>
        <button class="nc-button">{{ $ar ? 'بحث' : 'Search' }}</button>
    </form>
    <div class="nc-grid">
        @forelse ($publications ?? [] as $publication)
            <article class="nc-capability">
                @if ($publication->details['cover'] ?? null)
                    <img loading="lazy" alt="" src="{{ url('/research/'.$publication->slug.'/cover').PublicLocales::suffix() }}">
                @endif
                <p>{{ ResearchPublication::CATEGORIES[$publication->category][$i] }}{{ $publication->featured ? ($ar ? ' · مميز' : ' · Featured') : '' }}</p>
                <h3><a href="{{ url('/research/'.$publication->slug).PublicLocales::suffix() }}">{{ $publication->title }}</a></h3>
                <p>{{ $publication->summary }}</p>
                <p>{{ $publication->details['author'] ?? '' }} · {{ $publication->published_at->toDateString() }}</p>
                <p>{{ $ar ? 'آخر تحقق' : 'Last verified' }} · {{ $publication->details['verified'] ?? '' }}</p>
                <p>{{ max(1, (int) ceil(count(preg_split('/\s+/u', (string) ($publication->details['body'] ?? ''))) / 200)) }} {{ $ar ? 'دقائق قراءة تقريبًا' : 'min read (est.)' }}</p>
            </article>
        @empty
            <p>{{ $ar ? 'لا توجد منشورات مطابقة.' : 'No matching publications.' }}</p>
        @endforelse
    </div>
    @if ($publications?->previousPageUrl())<a class="nc-button" href="{{ $publications->previousPageUrl() }}">{{ $ar ? 'السابق' : 'Previous' }}</a>@endif
    @if ($publications?->nextPageUrl())<a class="nc-button" href="{{ $publications->nextPageUrl() }}">{{ $ar ? 'التالي' : 'Next' }}</a>@endif
    @if ($products->isNotEmpty())
        <h2>{{ $ar ? 'أبحاث مرتبطة بتطوير المنتجات' : 'Research and product development' }}</h2>
        <ul>
            @foreach ($products as $product)
                <li><a href="{{ route('our-work.show', $product->slug).PublicLocales::suffix() }}">{{ $product->name }}</a></li>
            @endforeach
        </ul>
    @endif
</main>
@endsection
