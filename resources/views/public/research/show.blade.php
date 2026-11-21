@extends('public.layout')
@php
    $ar = app()->isLocale('ar');
    $details = $publication->details;
    $researchSchema = [[
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $publication->title,
        'description' => $publication->summary,
        'inLanguage' => $publication->locale,
        'datePublished' => $publication->published_at->toAtomString(),
        'dateModified' => $publication->updated_at->toAtomString(),
        'publisher' => ['@id' => 'https://nexvary.com/#organization'],
    ]];
@endphp
@section('og-type', 'article')
@section('title', $publication->title.' | Nexvary Research')
@section('description', $publication->summary)
@section('canonical', 'https://nexvary.com/research/'.$publication->slug)
@section('content')
<main id="main-content" class="nc-section nc-research">
    <a href="{{ route('corporate.research').\App\Support\PublicLocales::suffix() }}">{{ $ar ? 'مكتبة الأبحاث' : 'Research library' }}</a>
    <article class="nx-ssr-copy">
        <h1>{{ $publication->title }}</h1>
        <p>{{ $details['subtitle'] ?? '' }}</p>
        <p>{{ $details['author'] ?? '' }} · {{ $publication->published_at->toDateString() }}</p>
        <p>{{ $ar ? 'آخر تحديث' : 'Last updated' }} · {{ $publication->updated_at->toDateString() }}</p>
        <p>{{ $ar ? 'آخر تحقق' : 'Last verified' }} · {{ $details['verified'] ?? '' }}</p>
        @if (filled($details['version'] ?? null))<p>{{ $ar ? 'إصدار البحث' : 'Research version' }} · {{ $details['version'] }}</p>@endif
        @if ($details['cover'] ?? null)
            <img alt="" src="{{ url('/research/'.$publication->slug.'/cover').\App\Support\PublicLocales::suffix() }}">
        @endif
        <h2>{{ $ar ? 'الملخص التنفيذي' : 'Executive summary' }}</h2>
        <p>{{ $publication->summary }}</p>
        @foreach (\App\Models\ResearchPublication::SECTIONS as $key => $labels)
            @if (filled($details[$key] ?? null))
                <h2>{{ $labels[$ar ? 1 : 0] }}</h2>
                <p>{!! nl2br(e($details[$key])) !!}</p>
            @endif
        @endforeach
        @if ($details['sources'] ?? [])
            <h2>{{ $ar ? 'المصادر' : 'References' }}</h2>
            <ul>@foreach ($details['sources'] as $source)<li><a href="{{ $source }}" rel="noopener">{{ $source }}</a></li>@endforeach</ul>
        @endif
    </article>
    @if ($related->isNotEmpty())
        <h2>{{ $ar ? 'منشورات ذات صلة' : 'Related publications' }}</h2>
        <ul>
            @foreach ($related as $item)
                <li><a href="{{ url('/research/'.$item->slug).\App\Support\PublicLocales::suffix() }}">{{ $item->title }}</a></li>
            @endforeach
        </ul>
    @endif
</main>
@endsection
