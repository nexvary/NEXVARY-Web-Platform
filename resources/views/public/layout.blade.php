@php
    $extraSchema = \App\Support\SiteTools::ready() ? app(\App\Services\WhiteLabel\StructuredData::class)->page(request()->getPathInfo(), app()->getLocale()) : null;
    $ar = $isRtl = app()->getLocale() === 'ar';
    $publicLocale = app()->getLocale();
    $publicLanguages = \App\Support\PublicLocales::forPath(request()->getPathInfo());
    $pageTitle = __(html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES, 'UTF-8'));
    $pageDescription = __(html_entity_decode(trim($__env->yieldContent('description')), ENT_QUOTES, 'UTF-8'));
    $baseCanonical = trim($__env->yieldContent('canonical'));
    $pageCanonical = $baseCanonical.\App\Support\PublicLocales::suffix();
    $nav = [['/', 'Home', 'الرئيسية'], ['/about', 'Company', 'الشركة'], ['/services', 'Technology', 'التقنية'], ['/research', 'Research', 'الأبحاث'], ['/contact', 'Contact', 'تواصل معنا']];
    $organization = ['@context'=>'https://schema.org','@type'=>'Organization','@id'=>'https://nexvary.com/#organization','name'=>'Nexvary Inc','legalName'=>'Nexvary Inc','url'=>'https://nexvary.com/','email'=>'info@nexvary.com','logo'=>'https://nexvary.com/assets/corporate/seal-512.png'];
    $website = ['@context'=>'https://schema.org','@type'=>'WebSite','@id'=>'https://nexvary.com/#website','name'=>'Nexvary Inc','url'=>'https://nexvary.com/','inLanguage'=>$publicLanguages,'publisher'=>['@id'=>'https://nexvary.com/#organization']];
    if (config('corporate-identity.registry_verified')) {
        $organization['foundingDate'] = config('corporate-identity.incorporated');
        $organization['identifier'] = config('corporate-identity.entity_id');
    }
@endphp
<!doctype html>
<html lang="{{ $publicLocale }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0a0a0a">
    <meta name="color-scheme" content="dark">
    <meta name="robots" content="{{ \App\Support\PublicIndexing::enabled() ? 'index,follow,max-image-preview:large' : 'noindex,nofollow' }}">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <link rel="canonical" href="{{ $pageCanonical }}">
    @foreach($publicLanguages as $language)
    <link rel="alternate" hreflang="{{ $language }}" href="{{ $baseCanonical }}{{ \App\Support\PublicLocales::suffix($language) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $baseCanonical }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Nexvary Inc">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $pageCanonical }}">
    <meta property="og:locale" content="{{ \App\Support\PublicLocales::openGraphLocale() }}">
    <meta property="og:image" content="https://nexvary.com/assets/corporate/seal-512.png">
    <meta property="og:image:width" content="512"><meta property="og:image:height" content="512">
    <meta property="og:image:alt" content="{{ __($ar ? 'ختم نيكسفاري الرسمي' : 'Official Nexvary corporate seal') }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="https://nexvary.com/assets/corporate/seal-512.png">
    <meta name="twitter:image:alt" content="{{ __($ar ? 'ختم نيكسفاري الرسمي' : 'Official Nexvary corporate seal') }}">
    <link rel="icon" href="/favicon.ico" sizes="16x16 32x32 48x48">
    @foreach([16,32,48] as $size)<link rel="icon" type="image/png" sizes="{{ $size }}x{{ $size }}" href="/assets/corporate/seal-{{ $size }}.png">@endforeach
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="manifest" href="/site.webmanifest">
    @vite(request()->routeIs('home')
        ? ['resources/css/corporate.css', 'resources/js/public.ts']
        : ['resources/css/public.css', 'resources/css/corporate.css', 'resources/js/public.ts'])
    <script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{!! json_encode([$organization, $website], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
    @unless(request()->routeIs('home'))<link rel="stylesheet" href="/assets/silver-mesh.css"><link rel="stylesheet" href="/assets/arabic-typography.css">@endunless
    @stack('head')
@if($extraSchema)<script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{!! json_encode($extraSchema, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}</script>@endif
</head>
<body class="nc-site{{ request()->routeIs('home') ? '' : ' nx-silver-mesh nx-arabic-type' }}">
<a href="#main-content" class="nc-skip">{{ __($ar ? 'انتقل إلى المحتوى' : 'Skip to content') }}</a>
<div class="nc-shell">
<header class="nc-header" data-testid="site-header">
    <a class="nc-brand" href="/{{ \App\Support\PublicLocales::suffix() }}" aria-label="{{ __($ar ? 'نيكسفاري — الرئيسية' : 'Nexvary Inc home') }}"><img src="/assets/corporate/seal-nav.webp" width="72" height="72" alt=""><span>NEXVARY INC<small>{{ __($ar ? 'التقنية والبحث والابتكار' : 'TECHNOLOGY · RESEARCH · INNOVATION') }}</small></span></a>
    <nav class="nc-nav" aria-label="{{ __($ar ? 'التنقل الرئيسي' : 'Primary navigation') }}">@foreach($nav as [$url,$en,$arabic])<a href="{{ $url }}{{ \App\Support\PublicLocales::suffix() }}" @if(request()->getPathInfo() === $url) aria-current="page" @endif>{{ __($ar ? $arabic : $en) }}</a>@if($url === '/contact')@include('public.header-fax')@endif @endforeach</nav>
    <details class="nc-language-picker"><summary class="nc-language">{{ \App\Support\PublicLocales::labels()[$publicLocale] }}</summary><nav aria-label="{{ $ar ? 'اللغات' : __('Languages') }}">@foreach($publicLanguages as $language)<a href="{{ request()->getPathInfo() }}{{ \App\Support\PublicLocales::suffix($language) }}" lang="{{ $language }}" hreflang="{{ $language }}" @if($language === $publicLocale) aria-current="true" @endif>{{ \App\Support\PublicLocales::labels()[$language] }}</a>@endforeach</nav></details>
    <details class="nc-menu"><summary>{{ __($ar ? 'القائمة' : 'Menu') }}</summary><nav aria-label="{{ __($ar ? 'قائمة الهاتف' : 'Mobile navigation') }}">@foreach($nav as [$url,$en,$arabic])<a href="{{ $url }}{{ \App\Support\PublicLocales::suffix() }}">{{ __($ar ? $arabic : $en) }}</a>@if($url === '/contact')@include('public.header-fax')@endif @endforeach</nav></details>
</header>
@unless(request()->routeIs('home'))<div class="nx-back-row"><a class="nx-back-button" data-testid="back-button" href="/{{ \App\Support\PublicLocales::suffix() }}">@include('public.icon', ['icon'=>'arrow']) {{ __($ar ? 'الرئيسية' : 'Home') }}</a></div>@endunless
@yield('content')
@if($extraSchema)<div class="nc-container">@include('white-label.schema-content')</div>@endif
<footer class="nc-footer">
    @php
        $footerLinks = [
            ['/', 'Home', 'الرئيسية', 'building'],
            ['/about', 'Company', 'الشركة', 'building'],
            ['/services', 'Technology', 'التقنية', 'code'],
            ['/research', 'Research', 'الأبحاث', 'research'],
            ['/contact', 'Contact', 'تواصل معنا', 'mail'],
            ['/privacy', 'Privacy Policy', 'سياسة الخصوصية', 'privacy'],
            ['/terms', 'Terms of Use', 'شروط الاستخدام', 'document'],
            ['/our-work', 'Our Work', 'أعمالنا', 'desktop'],
            ['/apps', 'Apps', 'التطبيقات', 'mobile'],
            ['/safescan', 'SafeScan', 'SafeScan', 'shield'],
        ];
    @endphp
    <div class="nc-footer-top">
        <div class="nc-footer-brand"><img src="/assets/corporate/seal-nav.webp" alt="" width="64" height="64" loading="lazy"><strong>NEXVARY INC</strong><p>{{ __($ar ? 'هندسة مستقبل رقمي أكثر أمانًا وذكاءً.' : 'Engineering a safer, smarter digital world.') }}</p></div>
        <nav class="nc-footer-links" aria-label="{{ __($ar ? 'روابط التذييل' : 'Footer navigation') }}">
            @foreach($footerLinks as [$url, $en, $arabic, $icon])
                <a class="nc-footer-card" href="{{ $url }}{{ \App\Support\PublicLocales::suffix() }}">@include('public.icon', ['icon'=>$icon])<span>{{ __($ar ? $arabic : $en) }}</span></a>
            @endforeach
        </nav>
        <div class="nc-footer-contact">
            <nav class="nc-footer-social" aria-label="{{ __($ar ? 'التواصل وحسابات الشركة' : 'Contact and company profiles') }}">
                <a class="nc-footer-card nc-footer-email" href="mailto:info@nexvary.com">@include('public.icon', ['icon'=>'mail'])<span dir="ltr">info@nexvary.com</span></a>
                <a class="nc-footer-card" href="https://www.facebook.com/share/14p9krEn5ij/" target="_blank" rel="noopener noreferrer">@include('public.footer-brand-icon', ['brand'=>'facebook'])<span>{{ __('Facebook') }}</span></a>
                <a class="nc-footer-card" href="https://www.youtube.com/@NexvaryInc" target="_blank" rel="noopener noreferrer">@include('public.footer-brand-icon', ['brand'=>'youtube'])<span>{{ __('YouTube') }}</span></a>
                <a class="nc-footer-card" href="https://x.com/Nexvary" target="_blank" rel="noopener noreferrer">@include('public.footer-brand-icon', ['brand'=>'x'])<span>{{ __('X') }}</span></a>
            </nav>
            <p>{{ __($ar ? 'بيانات الشركة كما قدّمها المالك: وايومنغ، الولايات المتحدة.' : 'Owner-supplied company jurisdiction: Wyoming, United States.') }}</p>
        </div>
    </div>
    <div class="nc-copyright">© {{ date('Y') }} Nexvary Inc. {{ __($ar ? 'جميع الحقوق محفوظة.' : 'All rights reserved.') }}</div>
@if(\App\Support\SiteTools::ready() && app(\App\Services\WhiteLabel\MonitoringSettings::class)->read()['analytics'])<p class="nc-container">{{ $ar ? 'يسجل هذا الموقع بيانات زيارات مختزلة لمدة 30 يومًا، مع بصمات IP تتغير يوميًا واحترام إشارة عدم التتبع DNT.' : 'This website records minimized traffic data for 30 days, with daily rotating IP hashes and respect for Do Not Track (DNT).' }}</p>@endif
</footer>
</div>
</body></html>
