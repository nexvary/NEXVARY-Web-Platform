@if($section==='home')
<section class="hero">
<img @if(($site['lab_visibility']??'')==='Hidden') hidden @endif class="lab"  fetchpriority="high" alt="{{ $t('Illustrative research laboratory','صورة توضيحية لمختبر أبحاث') }}" src="{{ isset($site['lab'])?'/media/'.$site['lab']:$asset.'lab.webp' }}">
<div class="identity">
@foreach(array_unique(explode(',',$site['hero_order']??'title,summary,specialties')) as $part)
@if($part==='title')
<h1>{{ Str::before($name,' ') }} <span>{{ Str::contains($name,' ')?Str::after($name,' '):'' }}</span></h1>
@elseif($part==='summary')
<p>{{ $site['summary']??'' }}</p>
@elseif($part==='specialties')
<ul>
@foreach(explode('|',$site['specialties']??$t('Nuclear Research|Advanced Technology|Sustainability|Scientific Strategy','البحث النووي|التكنولوجيا المتقدمة|الاستدامة|الاستراتيجية العلمية')) as $specialty)
<li><b><svg class="icon" aria-hidden="true"><use href="/assets/personal/icons.svg#{{ ['Atom','Layers','Leaf','ChartColumnIncreasing'][$loop->index%4] }}"/></svg></b>{{ $specialty }}</li>
@endforeach
</ul>
@endif
@endforeach
</div>
@if(($site['reactor_visibility']??'')!=='Hidden')
@if(isset($site['reactor']))<img class="blueprint" alt="" src="{{ $site['reactor']==='photo'?$asset.'reactor.webp':'/media/'.$site['reactor'] }}">@else @include('personal.blueprint') @endif
@endif
</section>
@foreach(array_unique(explode(',',str_replace(' ','',$site['sections']??'about,areas,projects,research,achievements,profiles'))) as $block)
@php($cards = $rows->where('kind',$block)->where('featured',true)->take($site['limit']??($block==='projects'?4:12)))
@if($block==='about' && $bio)
<a href="/about" class="bio glass"><h2><svg width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="18" cy="10" r="7"/><path d="M3 33Q3 19 18 19T33 33Z"/></svg>{{ $bio['title'] }}</h2><p>{{ $bio['summary']??'' }}</p><span><svg class="icon" aria-hidden="true"><use href="/assets/personal/icons.svg#Factory"/></svg><svg class="icon" aria-hidden="true"><use href="/assets/personal/icons.svg#FlaskConical"/></svg><svg class="icon" aria-hidden="true"><use href="/assets/personal/icons.svg#Atom"/></svg></span></a>
@elseif($block==='profiles')
<section class="profiles"><h2><svg class="icon" aria-hidden="true"><use href="/assets/personal/icons.svg#Contact"/></svg>　{{ $t('Profiles & IDs','الحسابات والمعرّفات') }}</h2><em>{{ $t('Academic, research and professional profiles.','حسابات أكاديمية وبحثية ومهنية.') }}</em>
@foreach($cards as $card)<a class="glass" href="{{ $card['url']??$path($card) }}">{{ $card['title'] }}　{{ $card['identifier']??'' }} ↗</a>@endforeach
<a class="glass" href="https://nexvary.com">Nexvary Inc.　↗</a><a class="glass" href="https://github.com/nexvary">GitHub · nexvary　↗</a></section>
@elseif($cards->count() || $block==='projects')
@php($dest = ['areas'=>'research','research'=>'publications'][$block]??$block)
<section class="shelf">
<div class="heading"><h2><svg class="icon" aria-hidden="true"><use href="/assets/personal/icons.svg#{{ $block==='projects'?'Rocket':'Layers' }}"/></svg> {{ $site[($block==='areas'?'research':$block).'_heading']??($block==='areas'?$t('Research & Publications','الأبحاث والمنشورات'):($block==='projects'?$t('Projects & Innovation','المشروعات والابتكار'):config('portfolio.types.'.$block.'.'.(int)$ar))) }}</h2>
<em>{{ $site[($block==='areas'?'research':$block).'_text']??($block==='areas'?$t('Selected research areas at the intersection of science, technology, resources, and strategy.','مجالات بحثية تجمع بين العلوم والتكنولوجيا والموارد والاستراتيجية.'):($block==='projects'?$t('From research to real-world impact — selected initiatives and technology projects.','من البحث إلى التطبيق — مبادرات ومشروعات تقنية مختارة.'):'') ) }}</em>
<a href="/{{ $block==='areas'?'publications':$dest }}">{{ $block==='projects'?$t('Explore All Projects','جميع المشروعات'):$t('View All','عرض الكل') }} {{ $block==='areas'?$nav['publications']:'' }} →</a></div>
<div class="cards {{ $block }}">
@forelse($cards as $card)
<a href="{{ $path($card) }}" class="glass card">
@if(isset($card['cover']))<img loading="lazy" alt="" src="/media/{{ $card['cover'] }}">
@elseif($block==='areas' && in_array($card['slug'],['ai','water','nuclear','green','strategy']))<img alt="" src="{{ $asset.$card['slug'] }}.{{ $card['slug']==='strategy'?'svg':'webp' }}">@endif
<strong>{{ $card['title'] }} @if($card['locale']!==$lang)<small>{{ strtoupper($card['locale']) }}</small>@endif</strong><span>{{ $card['summary']??'' }}</span><i>→</i>
</a>
@empty
<a class="glass empty" href="/projects">{{ $t('No projects have been published yet.','لم تُنشر مشروعات بعد.') }}</a>
@endforelse
</div></section>
@endif
@endforeach
@elseif($section==='portfolio' && $item)
@include('personal.portfolio')
@else
<article>
<a href="/">{{ $nav['home'] }}</a> / {{ $title }}
<h1>{{ $section==='search'?$t('Search','بحث'):($section==='achievements'?$t('Achievements & Recognition','الإنجازات والتكريم'):$title) }}</h1>
@if($section==='contact')
@if(session('sent'))<p role="status">{{ $t('Message received. Thank you.','شكرًا، استلمنا رسالتك.') }}</p>@endif
<form method="post" action="/contact" class="grid">@csrf
@foreach(['name'=>'الاسم','email'=>'البريد الإلكتروني','company'=>'المؤسسة','country'=>'الدولة','subject'=>'الموضوع'] as $field=>$label)
<label>{{ $t(ucfirst($field),$label) }}<input name="{{ $field }}" type="{{ $field==='email'?'email':'text' }}" value="{{ old($field) }}" @required(!in_array($field,['country','company']))></label>
@endforeach
<label>{{ $t('Collaboration','نوع التعاون') }}<select name="reason">@foreach(config('portfolio.reasons') as $reason=>$arabic)<option value="{{ $reason }}">{{ $t($reason,$arabic) }}</option>@endforeach</select></label>
<input name="website" hidden tabindex="-1" autocomplete="off">
<label class="wide">{{ $t('Message','الرسالة') }}<textarea name="message" minlength="10" required>{{ old('message') }}</textarea></label><button class="gold">{{ $t('Send message','إرسال الرسالة') }}</button>
</form>
@else
@if($section==='achievements' && !$item)
<div class="filters"><a href="/achievements">{{ $t('All','الكل') }}</a>
@foreach($rows->where('kind','credentials') as $cat)<a href="/achievements?credential={{ $cat['slug'] }}">{{ $cat['title'] }}</a>@endforeach
@foreach($rows->where('kind','achievements')->pluck('type')->filter()->unique() as $type)
<a href="/achievements?type={{ rawurlencode($type) }}">{{ $type }}</a>
@endforeach</div>
@endif
@if($section==='projects' && !$item)
<div class="filters"><a href="/projects">{{ $t('All','الكل') }}</a>
@foreach($rows->where('kind','categories') as $category)<a href="/projects?category={{ $category['slug'] }}">{{ $category['title'] }}</a>@endforeach</div>
@endif
@if(in_array($section,['search','publications']) && !$item)
<form class="filters">
<input aria-label="{{ $t('Search','بحث') }}" name="q" placeholder="{{ $t('Search','بحث') }}" value="{{ request('q') }}">
<input name="year" aria-label="{{ $t('Year','السنة') }}" placeholder="{{ $t('Year','السنة') }}" value="{{ request('year') }}">
<select name="category" aria-label="{{ $nav['research'] }}"><option value="">{{ $nav['research'] }}</option>@foreach($rows->where('kind','areas') as $area)<option @selected(request('category')===$area['slug']) value="{{ $area['slug'] }}">{{ $area['title'] }}</option>@endforeach</select>
<select name="language" aria-label="{{ $t('Language','اللغة') }}"><option value="">EN / AR</option>@foreach(['en','ar'] as $l)<option @selected(request('language')===$l)>{{ $l }}</option>@endforeach</select><button>{{ $t('Search','بحث') }}</button></form>
@endif
@if($item)
@if($item['locale']!==$lang)<p>{{ $t('Available in Arabic only','متاح بالإنجليزية فقط') }}</p>@endif
@if(isset($item['cover']))<img class="cover" src="/media/{{ $item['cover'] }}" alt="">@endif
@if($item['key']==='me.areas.nuclear')<img class="cover" src="{{ $asset }}reactor.webp" alt="{{ $t('Illustrative concept only','تصور توضيحي فقط') }}">@endif
@if($section==='about')
@if(isset($site['portrait']) && ($site['person_visibility']??'')!=='Hidden')<img class="cover" src="/media/{{ $site['portrait'] }}" alt="{{ $name }}">@endif
@foreach(['cv','dossier'] as $f) @isset($site[$f])<a href="/media/{{ $site[$f] }}?download">{{ strtoupper($f) }} PDF</a>@endisset @endforeach
<p><a href="/achievements">{{ $t('Achievements & Recognition','الإنجازات والتكريم') }} →</a></p>
@endif
@if($section==='verify')
<p>{{ $name }} · {{ $item['slug'] }}</p>@php($state=($item['verification']??null)==='Revoked'?'Revoked':(isset($item['expiry']) && $item['expiry']<date('Y-m-d')?'Expired':($item['verification']??'Self-Declared')))
<b>{{ $t($state,config('personal-options.'.$state,$state)) }}</b>
<p>{{ $t('A SHA-256 checksum verifies file integrity only. Self-declared records are not independent accreditation.','البصمة تثبت سلامة الملف فقط. الإقرار الذاتي لا يعني اعتمادًا مستقلًا.') }}</p>
<div data-qr="{{ $canonical }}"></div>
@endif
@foreach(App\Support\PersonalCatalog::fields($kind) as $field)
@if(isset($item[$field]) && !in_array($field,['title','cover','selection','verification','seo_title','seo_description','program']))
@if($field==='clip')
<video controls preload="metadata" src="/media/{{ $item[$field] }}" aria-label="{{ $item['title'] }}"></video>
@elseif($field==='credential')
<p>{{ $rows->get('me.credentials.'.$item[$field])['title']??'' }}</p>
@elseif($field==='gallery')
<div class="gallery">@foreach(explode(',',$item['gallery']) as $hash)
@if(isset($gallery[$hash]))<a href="/media/{{ $hash }}"><img loading="lazy" src="/media/{{ $hash }}?thumb" alt="{{ $gallery[$hash]['alt_'.$lang]??$item['title'] }}"></a>@endif
@endforeach</div>
@elseif($field==='related')
@foreach($rows->only(array_map('trim',explode(',',$item['related'])))->whereIn('kind',['projects','achievements','research','areas']) as $linked)<p><a href="{{ $path($linked) }}">{{ $linked['title'] }} ↗</a></p>@endforeach
@elseif(in_array($field,config('portfolio.files')))
<p><a href="/media/{{ $item[$field] }}">{{ $t(ucfirst($field),config('personal-fields.'.$field)) }} ↗</a>　<a href="/media/{{ $item[$field] }}?download">{{ $t('Download','تنزيل') }}</a></p>
@if($field==='evidence')<code>SHA-256 {{ $item[$field] }}</code>@endif
@elseif(in_array($field,config('portfolio.urls')))<p><a href="{{ $item[$field] }}" rel="noopener noreferrer">{{ $t(ucfirst($field),config('personal-fields.'.$field)) }} ↗</a></p>
@else
@if(!in_array($field,['summary','body']))<h3>{{ $t(ucfirst($field),config('personal-fields.'.$field)) }}</h3>@endif
<p class="prose" id="{{ $field }}">{{ $ar && isset(config('portfolio.options')[$field])?(config('personal-options')[$item[$field]]??$item[$field]):$item[$field] }}</p>
@endif
@endif
@endforeach
@if($kind==='research')
@foreach($versions??[] as $locale=>$edition)
@if(isset($edition['pdf']) && $locale!==$item['locale'])<p><a href="/media/{{ $edition['pdf'] }}?download">PDF · {{ strtoupper($locale) }} ↓</a></p>@endif
@endforeach
<a href="/publications/{{ $item['slug'] }}/bib">BibTeX</a> · <a href="/publications/{{ $item['slug'] }}/ris">RIS</a>
<button data-copy="{{ $item['citation']??$item['title'] }}">{{ $t('Copy citation','نسخ الاقتباس') }}</button>
<button data-copy="{{ $canonical }}">{{ $t('Copy link','نسخ الرابط') }}</button>
@endif
@endif
@forelse($items as $entry)
@if($entry['kind']==='timeline')<details><summary>{{ $entry['date']??'' }} · {{ $entry['title'] }}</summary>{{ $entry['summary']??'' }}</details>
@else
<a id="chapter-{{ $loop->iteration }}" class="result glass" href="{{ $path($entry) }}"><strong>{{ $entry['title'] }} ↗</strong> <small>{{ strtoupper($entry['locale']) }}</small><p>{{ $entry['summary']??'' }}</p></a>
@endif
@empty
@if(!$item || $kind==='areas')<p>{{ $t('No published entries to display.','لا توجد مواد منشورة للعرض.') }}</p>@endif
@endforelse
@if(isset($pager) && $pager->hasPages())
<nav class="filters" aria-label="{{ $t('Search pages','صفحات البحث') }}">
@if($pager->previousPageUrl())<a rel="prev" href="{{ $pager->previousPageUrl() }}">{{ $t('Previous','السابق') }}</a>@endif
@if($pager->nextPageUrl())<a rel="next" href="{{ $pager->nextPageUrl() }}">{{ $t('Next','التالي') }}</a>@endif
</nav>
@endif
@endif
</article>
@endif
