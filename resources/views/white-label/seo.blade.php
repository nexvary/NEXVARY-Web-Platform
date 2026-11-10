<!doctype html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>{{ $brand['name'] }} — SEO</title><link rel="stylesheet" href="/assets/white-label/theme.css"><link rel="stylesheet" href="/assets/white-label/intelligence.css"></head>
<body><main class="shell editor" id="content">
<nav><a href="{{ route('admin.white-label.security', ['lang'=>$locale]) }}">{{ $locale === 'ar' ? 'مركز الأمان' : 'Security Center' }}</a><a href="{{ route('admin.branding', ['lang'=>$locale]) }}">{{ $locale === 'ar' ? 'العودة إلى إدارة الموقع' : 'Back to website management' }}</a><a href="{{ route('admin.white-label.seo', ['lang'=>$locale === 'ar' ? 'en' : 'ar']) }}">{{ $locale === 'ar' ? 'English' : 'العربية' }}</a></nav>
<h1><svg class="intelligence-icon" viewBox="0 0 40 40" aria-hidden="true"><rect x="2" y="2" width="36" height="36" rx="10" fill="#142438"/><path d="M10 29V19h5v10z" fill="#29b6ff"/><path d="M18 29V13h5v16z" fill="#68efa8"/><path d="M26 29V8h5v21z" fill="#d3def0"/></svg>{{ $locale === 'ar' ? 'تدقيق SEO المحلي' : 'Local SEO Intelligence' }}</h1>
<p>{{ $locale === 'ar' ? 'فحص HTML المولد للصفحات والترجمات داخل هذا التثبيت. لا يجري اتصالات خارجية ولا يقيس ترتيب البحث أو سرعة الشبكة.' : 'Checks rendered pages and translations in this installation. No external requests, ranking predictions or network performance measurements.' }}</p>
<form method="post" action="{{ route('admin.white-label.seo.run') }}">@csrf<button class="button">{{ $locale === 'ar' ? 'تشغيل التدقيق وحفظه' : 'Run and save audit' }}</button></form>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if(!$audit)<p role="status">{{ $locale === 'ar' ? 'لا توجد نتائج بعد. شغل التدقيق لإنشاء نتائج فعلية.' : 'No audits yet. Run an audit to generate actual results.' }}</p>
@else
<p>{{ $locale === 'ar' ? 'آخر تدقيق' : 'Last audit' }}: <time>{{ $audit->created_at }}</time></p>
<div class="score-grid">@foreach(['overall'=>['Overall','الإجمالي'],'technical'=>['Technical','التقني'],'content'=>['Metadata & content','البيانات والمحتوى'],'indexability'=>['Indexability','قابلية الفهرسة'],'performance'=>['Performance','الأداء']] as $key=>$labels)<section class="panel"><h2>{{ $labels[$locale === 'ar' ? 1 : 0] }}</h2><strong>{{ $scores[$key] === null ? ($locale === 'ar' ? 'غير مقاس' : 'Not measured') : $scores[$key].' / 100' }}</strong></section>@endforeach</div>
<p>{{ $locale === 'ar' ? 'الدرجة = نسبة الاختبارات الناجحة بأوزان متساوية. تعطيل الفهرسة مقصود في التثبيت الجديد. لا تثبت الدرجة تصدر نتائج البحث.' : 'Score = percentage of equally weighted checks passed. Noindex is intentional for a new installation. Scores do not establish search ranking.' }}</p>
@foreach($pages as $page)<section class="panel finding"><h2><bdi>{{ $page['url'] }}</bdi></h2><ul>@foreach($page['checks'] as $check)<li class="{{ $check['passed'] ? 'passed' : 'warning' }}"><strong>{{ $check['passed'] ? ($locale === 'ar' ? 'نجح' : 'Pass') : ($locale === 'ar' ? 'يحتاج مراجعة' : 'Review') }} · {{ $check['code'] }}</strong>@if(!$check['passed'])<p>{{ $check['recommendation'] }}</p>@endif</li>@endforeach</ul></section>@endforeach
@endif
</main></body></html>
