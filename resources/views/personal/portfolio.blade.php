@php
$program=$item['program']??match($item['slug']){'research'=>'Research','entrepreneurship'=>'Entrepreneurship','global-talent'=>'Talent',default=>'Residence'};
[$heading,$focus,$fields]=match($program){
 'Research'=>[$t('Research portfolio','ملف الباحث'),$t('Methods and findings','المنهجية والنتائج'),['authors','date','abstract','methodology','findings','review','citation']],
 'Employment'=>[$t('Professional profile','الملف الوظيفي'),$t('Experience and skills','الخبرات والمهارات'),['organization','start','date','contribution','technology','results']],
 'Entrepreneurship'=>[$t('Entrepreneur portfolio','ملف رائد الأعمال'),$t('Ventures and outcomes','المشروعات والنتائج'),['owner','stage','problem','solution','contribution','impact']],
 'Talent'=>[$t('Talent portfolio','ملف المواهب'),$t('Recognition and impact','التكريم والأثر'),['type','organization','date','contribution','findings','impact']],
 default=>[$t('Golden residence','الإقامة الذهبية'),$t('Supporting evidence','الأدلة الداعمة'),['organization','date','certificate','expiry','contribution','impact']],
};
@endphp
<article class="application" data-program="{{ $program }}">
<button id="print">{{ $t('Print / Save PDF','طباعة / حفظ PDF') }}</button>
<div class="folio">
<img alt="" width="84" src="/assets/corporate/seal-nav.webp">
<h1>{{ $name }}</h1><h2>{{ $heading }}</h2><p>{{ $item['title'] }} · {{ today()->toDateString() }}</p>
<p>{{ $item['summary']??'' }}</p>
</div>
<h2>{{ $t('Contents','الفهرس') }}</h2>
<ol>@foreach($items as $entry)<li><a href="#chapter-{{ $loop->iteration }}">{{ $entry['title'] }}</a></li>@endforeach</ol>
<p>{{ $bio['summary']??'' }}</p>
@if($program==='Employment')<p>{{ $bio['experience']??'' }} {{ $bio['skills']??'' }}</p>@endif
@if($program==='Entrepreneurship')<p>{{ $bio['entrepreneurship']??'' }}</p>@endif
<p class="prose">{{ $item['body']??'' }}</p>
<h2>{{ $focus }}</h2>
@forelse($items as $entry)
@php($link=$base.$path($entry).'?lang='.$entry['locale'])
<section class="chapter" id="chapter-{{ $loop->iteration }}">
<h3>{{ $loop->iteration }} · <a href="{{ $link }}">{{ $entry['title'] }}</a> <small>{{ strtoupper($entry['locale']) }}</small></h3>
<p>{{ $entry['summary']??'' }}</p>
@foreach($fields as $field)
@isset($entry[$field])<p><strong>{{ $ar?config('personal-fields.'.$field):ucfirst($field) }}</strong> · {{ $ar && isset(config('portfolio.options')[$field])?config('personal-options.'.$entry[$field],$entry[$field]):$entry[$field] }}</p>@endisset
@endforeach
@if($entry['kind']==='achievements')
@php($state=($entry['verification']??'')==='Revoked'?'Revoked':(isset($entry['expiry'])&&$entry['expiry']<today()->toDateString()?'Expired':($entry['verification']??'Self-Declared')))
<p>{{ $t($state,config('personal-options.'.$state)) }} · {{ $entry['slug'] }}</p>
@endif
@isset($entry['doi'])<a dir="ltr" href="https://doi.org/{{ $entry['doi'] }}">DOI {{ $entry['doi'] }}</a>@endisset
<div class="reference"><div data-qr="{{ $link }}"></div><a dir="ltr" href="{{ $link }}">{{ $link }}</a></div>
</section>
@empty<p>{{ $t('Select published entries in the studio.','اختر سجلات منشورة في المحرر.') }}</p>@endforelse
</article>
