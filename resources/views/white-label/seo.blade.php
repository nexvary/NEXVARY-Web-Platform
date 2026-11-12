@extends('white-label.owner-layout', ['module' => 'seo'])
@section('owner-content')
@php($ar = $locale === 'ar')
<p>{{ $locale === 'ar' ? 'فحص HTML المولد للصفحات والترجمات داخل هذا التثبيت. لا يجري اتصالات خارجية ولا يقيس ترتيب البحث أو سرعة الشبكة.' : 'Checks rendered pages and translations in this installation. No external requests, ranking predictions or network performance measurements.' }}</p>
<form method="post" action="{{ route('admin.white-label.seo.run') }}">@csrf<button class="button">{{ $locale === 'ar' ? 'تشغيل التدقيق وحفظه' : 'Run and save audit' }}</button></form>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if(!$audit)<p role="status">{{ $locale === 'ar' ? 'لا توجد نتائج بعد. شغل التدقيق لإنشاء نتائج فعلية.' : 'No audits yet. Run an audit to generate actual results.' }}</p>
@else
<p>{{ $locale === 'ar' ? 'آخر تدقيق' : 'Last audit' }}: <time>{{ $audit->created_at }}</time></p>
<div class="score-grid">@foreach(['overall'=>['Overall','الإجمالي'],'technical'=>['Technical','التقني'],'content'=>['Metadata & content','البيانات والمحتوى'],'indexability'=>['Indexability','قابلية الفهرسة'],'performance'=>['Performance','الأداء']] as $key=>$labels)<section class="panel"><h2><img class="card-icon" src="/assets/admin/icons/overview.svg" width="30" height="30" alt="">{{ $labels[$locale === 'ar' ? 1 : 0] }}</h2><strong>{{ $scores[$key] === null ? ($locale === 'ar' ? 'غير مقاس' : 'Not measured') : $scores[$key].' / 100' }}</strong></section>@endforeach</div>
<p>{{ $locale === 'ar' ? 'الدرجة = نسبة الاختبارات الناجحة بأوزان متساوية. تعطيل الفهرسة مقصود في التثبيت الجديد. لا تثبت الدرجة تصدر نتائج البحث.' : 'Score = percentage of equally weighted checks passed. Noindex is intentional for a new installation. Scores do not establish search ranking.' }}</p>
@foreach($pages as $page)<section class="panel finding"><h2><img class="card-icon" src="/assets/admin/icons/overview.svg" width="30" height="30" alt=""><bdi>{{ $page['url'] }}</bdi></h2><ul>@foreach($page['checks'] as $check)<li class="{{ $check['passed'] ? 'passed' : 'warning' }}"><strong>{{ $check['passed'] ? ($locale === 'ar' ? 'نجح' : 'Pass') : ($locale === 'ar' ? 'يحتاج مراجعة' : 'Review') }} · {{ $check['code'] }}</strong>@if(!$check['passed'])<p>{{ $check['recommendation'] }}</p>@endif</li>@endforeach</ul></section>@endforeach
@endif
@endsection
