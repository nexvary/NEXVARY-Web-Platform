@php
    $ar = $locale === 'ar';
    $tools = [
        'seo' => ['admin.white-label.seo', 'overview', 'تدقيق SEO', 'SEO Intelligence', 'جودة الصفحات وقابلية الفهرسة', 'Page quality and indexability'],
        'security' => ['admin.white-label.security', 'security', 'مركز الأمان', 'Security Center', 'الإعدادات وسلامة ملفات الموقع', 'Configuration and source integrity'],
        'monitoring' => ['admin.white-label.monitoring', 'audit', 'الزيارات والتنبيهات', 'Traffic & alerts', 'الإحصاءات وسياسات الوصول والمراقبة', 'Analytics, access policies and monitoring'],
        'integrations' => ['admin.white-label.integrations', 'connections', 'ربط الخدمات', 'Integrations', 'Google وPageSpeed وCloudflare', 'Google, PageSpeed and Cloudflare'],
        'scans' => ['admin.white-label.scans', 'safescan', 'فحص الموقع', 'Site assessment', 'فحوص النطاق والاعتماديات', 'Domain and dependency assessments'],
        'schema' => ['admin.white-label.schema', 'structured', 'البيانات المنظمة', 'Structured data', 'محتوى واضح لمحركات البحث', 'Truthful search engine metadata'],
        'system' => ['admin.white-label.system', 'settings', 'حالة النظام', 'System health', 'متطلبات التشغيل والمهام المجدولة', 'Runtime requirements and scheduled workers'],
        'editor' => ['admin.branding', 'content', 'هوية الشركة والمحتوى', 'Brand & content', 'بيانات الشركة والصفحات والترجمات', 'Company identity, pages and translations'],
        'updates' => ['admin.white-label.updates', 'deployments', 'تحديثات البرنامج', 'Software updates', 'تحقق من الإصدارات الجديدة وثبّتها', 'Check and install verified releases'],
        'license' => ['admin.white-label.license', 'verified', 'الترخيص', 'License', 'نوع الترخيص وصلاحية التحديثات', 'License status and update entitlement'],
    ];
    $tool = $tools[$module];
    $heading = $tool[$ar ? 2 : 3];
    $back = route('admin.dashboard', ['lang' => $locale]);
    $navItem = function(string $key) use ($tools, $locale, $ar, $module): string {
        $item = $tools[$key];
        $current = $key === $module ? ' aria-current="page"' : '';
        $href = route($item[0], ['lang' => $locale]);
        $icon = e($item[1]);
        $label = e($item[$ar ? 2 : 3]);
        return "<a href=\"{$href}\"{$current}><img src=\"/assets/admin/icons/{$icon}.svg\" width=\"28\" height=\"28\" alt=\"\"><span>{$label}</span></a>";
    };
@endphp
<!doctype html>
<html lang="{{ $locale }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow"><meta name="color-scheme" content="dark">
<title>{{ $brand['name'] }} — {{ $heading }}</title>
<link rel="stylesheet" href="/assets/white-label/theme.css"><link rel="stylesheet" href="/assets/white-label/intelligence.css"><link rel="stylesheet" href="/assets/white-label/owner.css">
<link rel="stylesheet" href="/assets/silver-mesh.css"><link rel="stylesheet" href="/assets/arabic-typography.css">
</head>
<body class="owner-tools nx-arabic-type" data-module="{{ $module }}">
<a class="skip" href="#content">{{ $ar ? 'انتقل إلى المحتوى' : 'Skip to content' }}</a>
<aside class="owner-sidebar">
<a class="owner-brand" href="{{ $back }}"><img src="{{ $brand['logo'] }}" width="46" height="46" alt=""><span>{{ $brand['name'] }}<small>{{ $ar ? 'لوحة المالك' : 'Owner workspace' }}</small></span></a>
<nav aria-label="{{ $ar ? 'أدوات إدارة الموقع' : 'Site management tools' }}">

  {{-- Website Management --}}
  <p class="owner-nav-label" aria-hidden="true">{{ $ar ? 'المحتوى والهوية' : 'WEBSITE' }}</p>
  @if(\App\Support\Brand::enabled())
    {!! $navItem('editor') !!}
  @endif
  {!! $navItem('schema') !!}

  {{-- SEO & Intelligence --}}
  <p class="owner-nav-label owner-nav-label--section" aria-hidden="true">{{ $ar ? 'تهيئة محركات البحث' : 'SEO & INTELLIGENCE' }}</p>
  {!! $navItem('seo') !!}
  {!! $navItem('scans') !!}

  {{-- Security & Monitoring --}}
  <p class="owner-nav-label owner-nav-label--section" aria-hidden="true">{{ $ar ? 'الأمان والمراقبة' : 'SECURITY' }}</p>
  {!! $navItem('security') !!}
  {!! $navItem('monitoring') !!}

  {{-- Integrations --}}
  <p class="owner-nav-label owner-nav-label--section" aria-hidden="true">{{ $ar ? 'التكاملات' : 'INTEGRATIONS' }}</p>
  {!! $navItem('integrations') !!}

  {{-- System & Maintenance --}}
  <p class="owner-nav-label owner-nav-label--section" aria-hidden="true">{{ $ar ? 'النظام والصيانة' : 'SYSTEM' }}</p>
  {!! $navItem('system') !!}
  {!! $navItem('updates') !!}

  {{-- License & Subscription --}}
  <p class="owner-nav-label owner-nav-label--section" aria-hidden="true">{{ $ar ? 'الترخيص' : 'LICENSE' }}</p>
  {!! $navItem('license') !!}

</nav>
<a class="owner-back" href="{{ $back }}"><img src="/assets/admin/icons/command.svg" width="24" height="24" alt="">{{ $ar ? 'لوحة الإدارة الرئيسية' : 'Main dashboard' }}</a>
</aside>
<div class="owner-workspace">
<header class="owner-toolbar"><a href="{{ $back }}">{{ $ar ? 'لوحة الإدارة' : 'Dashboard' }}</a><span aria-hidden="true">/</span><span>{{ $heading }}</span><a class="owner-language" href="{{ route($tool[0], ['lang' => $ar ? 'en' : 'ar']) }}"><img src="/assets/admin/icons/languages.svg" width="23" height="23" alt="">{{ $ar ? 'English' : 'العربية' }}</a></header>
<main id="content" class="owner-main">
<div class="owner-page-heading"><span class="owner-heading-icon intelligence-icon" aria-hidden="true"><img src="/assets/admin/icons/{{ $tool[1] }}.svg" width="44" height="44" alt=""></span><div><p class="owner-eyebrow">{{ $ar ? 'أدوات المالك' : 'OWNER TOOLS' }}</p><h1>{{ $heading }}</h1><p>{{ $tool[$ar ? 4 : 5] }}</p></div><span class="owner-private"><img src="/assets/admin/icons/shield.svg" width="20" height="20" alt="">{{ $ar ? 'وصول خاص' : 'Private access' }}</span></div>
<div class="owner-content">@yield('owner-content')</div>
<footer class="owner-footer"><span>{{ $brand['name'] }}</span><a href="{{ $back }}">{{ $ar ? 'العودة إلى لوحة الإدارة' : 'Back to dashboard' }}</a></footer>
</main></div></body></html>
