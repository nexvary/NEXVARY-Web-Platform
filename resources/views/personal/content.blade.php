@if($section==='home')
@include('personal.home')
@elseif($section==='achievements' && !$item && !request()->hasAny(['type','credential']))
<h1 class="tree-heading">{{ $t('Achievement tree','شجرة الإنجازات') }}</h1>
@include('personal.tree')
@elseif($section==='portfolio' && $item)
@include('personal.portfolio')
@else
<article class="{{ $section==='publications'?'library':($section==='memberships'?'membership-directory':'') }}">
<a href="/">{{ $nav['home'] }}</a> / @if($item && isset($nav[$section]))<a href="/{{ $section }}">{{ $nav[$section] }}</a>@else {{ $title }} @endif
<h1>{{ $section==='search'?$t('Search','بحث'):($section==='achievements'?$t('Achievement tree','شجرة الإنجازات'):$title) }}</h1>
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
@if($section==='memberships' && !$item)
<p>{{ $t('Research identities, publication profiles and professional participation. An external registration or owner declaration is not an institutional endorsement.','الهويات البحثية وملفات النشر والمشاركات المهنية. التسجيل الخارجي أو إفادة المالك لا يعني اعتمادًا من المؤسسة.') }}</p>
@endif
@if($section==='news' && !$item)
<div class="filters"><a href="/news">{{ $t('All','الكل') }}</a>
@foreach(['topic','source'] as $filter)
@foreach($rows->where('kind',$filter.'s') as $opt)
<a href="/news?{{ $filter }}={{ $opt['slug'] }}" @if(request($filter)===$opt['slug']) aria-current="page" @endif>{{ $opt['title'] }}</a>
@endforeach
@endforeach</div>
@endif
@if($section==='projects' && !$item)
<div class="filters"><a href="/projects">{{ $t('All','الكل') }}</a>
@foreach($rows->where('kind','categories') as $category)<a href="/projects?category={{ $category['slug'] }}">{{ $category['title'] }}</a>@endforeach</div>
@endif
@if(in_array($section,['search','publications']) && !$item)
<form class="filters">
<input aria-label="{{ $t('Search','بحث') }}" name="q" placeholder="{{ $t('Search','بحث') }}" value="{{ request('q') }}">
<label>{{ $t('From','من') }} <input type="date" name="from" value="{{ request('from') }}"></label>
<label>{{ $t('Until','حتى') }} <input type="date" name="until" value="{{ request('until') }}"></label>
<input name="year"  aria-label="{{ $t('Year','السنة') }}" placeholder="{{ $t('Year','السنة') }}" value="{{ request('year') }}">
<select name="category" aria-label="{{ $nav['research'] }}"><option value="">{{ $nav['research'] }}</option>@foreach($rows->where('kind','areas') as $area)<option @selected(request('category')===$area['slug']) value="{{ $area['slug'] }}">{{ $area['title'] }}</option>@endforeach</select>
<select name="language" aria-label="{{ $t('Language','اللغة') }}"><option value="">EN / AR</option>@foreach(['en','ar'] as $l)<option @selected(request('language')===$l)>{{ $l }}</option>@endforeach</select><button>{{ $t('Search','بحث') }}</button></form>
@endif
@if($item)
@if($item['locale']!==$lang)<p>{{ $t('Available in Arabic only','متاح بالإنجليزية فقط') }}</p>@endif
@if($kind==='projects')
@isset($item['product_logo'])<img width="80" src="/media/{{ $item['product_logo'] }}" alt="">@endisset
@if(($item['screen']??'')==='tower' && !isset($item['product_logo']))<img width="80" src="{{ $asset }}tower-logo.png" alt="">@endif
@include('personal.project-images')
@elseif($kind==='news')
@include('personal.story',['entry'=>$item])
@elseif($kind==='memberships')
@include('personal.identity',['entry'=>$item])
@elseif($kind==='research')
<div class="cover-sheet">
@if(isset($item['cover']))<img class="cover" src="/media/{{ $item['cover'] }}" alt="">@else
<small>{{ $t('Library cover','غلاف المكتبة') }} · {{ $item['date']??'' }}</small>
<strong>{{ $item['title'] }}</strong><span>{{ $item['authors']??'' }}</span>
@endif
@foreach($versions??[] as $code=>$edition)
@if($code!==$item['locale'])<span lang="{{ $code }}" dir="auto">{{ $edition['title'] }}</span>@endif
@endforeach
</div>
@if(!isset($item['methodology'],$item['conclusions'],$item['recommendations'],$item['objectives'],$item['problem']))
<p class="notice">{{ $t('This entry uses available publication metadata and summaries. Consult the original for sections omitted here. Peer review is unconfirmed.','يعتمد العرض على بيانات النشر والملخصات المتاحة. راجع الأصل للأقسام غير المعروضة. لم يُثبت التحكيم العلمي.') }}</p>
@endif
@elseif(isset($item['cover']))<img class="cover" src="/media/{{ $item['cover'] }}" alt="">@endif
@if($item['key']==='me.areas.nuclear')<img class="cover" src="{{ $asset }}reactor.webp" alt="{{ $t('Illustrative concept only','تصور توضيحي فقط') }}">@endif

@if($section==='about')
<h2><img width="100" height="75" src="{{ $seal }}" alt=""> {{ $name }}</h2>
<p>{{ $t('Company Founder · Independent Researcher · Technology Strategist · Entrepreneur','مؤسس شركة · باحث مستقل · استراتيجي تقني · رائد أعمال') }} · NEXVARY Inc.</p>
@include('personal.contact-links')
<p><a href="/memberships">{{ $nav['memberships'] }}</a> · <a href="https://orcid.org/0009-0004-6718-2360">ORCID</a></p>
@if(isset($site['portrait']) && ($site['person_visibility']??'')!=='Hidden')<img class="cover" src="/media/{{ $site['portrait'] }}" alt="{{ $name }}">@endif
@foreach(['cv','dossier'] as $f) @isset($site[$f])<a href="/media/{{ $site[$f] }}?download">{{ strtoupper($f) }} PDF</a>@endisset @endforeach
<p><a href="/achievements">{{ $t('Achievement tree','شجرة الإنجازات') }} →</a></p>
@endif
@if($section==='verify')
<p>{{ $name }} · {{ $item['slug'] }}</p>@php $state=($item['verification']??null)==='Revoked'?'Revoked':(isset($item['expiry']) && $item['expiry']<date('Y-m-d')?'Expired':($item['verification']??'Self-Declared')); @endphp
<b>{{ $t($state,config('personal-options.'.$state,$state)) }}</b>
<p>{{ $t('A SHA-256 checksum verifies file integrity only. Self-declared records are not independent accreditation.','البصمة تثبت سلامة الملف فقط. الإقرار الذاتي لا يعني اعتمادًا مستقلًا.') }}</p>
<div data-qr="{{ $canonical }}"></div>
@endif
@php
$fields=App\Support\PersonalCatalog::fields($kind);
if($kind==='news') $fields=['summary','body','keywords'];
if($kind==='memberships') $fields=['summary','body','evidence'];
$meta=match($kind){
    'research'=>['authors','date','category','secondary','type','doi','publisher','license','version'],
    'projects'=>['stage','version','date','technology','category','platforms'],
    default=>[]
};
$meta=array_intersect($meta,array_keys($item));
if($kind==='research') $fields=array_unique(array_merge(['summary','abstract','objectives','methodology','findings','conclusions','limitations'],$fields));
@endphp
@if($meta)
<dl class="facts">
@foreach($meta as $key)
<dt>{{ $key==='date' && $kind==='projects'?$t('Last update','آخر تحديث'):$t($key==='doi'?'DOI':ucfirst($key),config('personal-fields.'.$key)) }}</dt>
<dd dir="auto">{{ in_array($key,['category','platforms','secondary'])?($rows->get('me.'.($kind==='projects'?'categories':'areas').'.'.$item[$key])['title']??$item[$key]):($ar && $key==='stage'?config('personal-options.'.$item[$key],$item[$key]):$item[$key]) }}</dd>
@endforeach
</dl>
@endif
@foreach(array_diff($fields,$meta) as $field)
@if(isset($item[$field]) && !in_array($field,['title','cover','selection','verification','seo_title','seo_description','program','icon','theme_icon','card_title','screen','theme_title','theme_summary','theme_position','gallery','product_logo']))
@if($field==='zenodo')
@continue
@elseif($kind==='projects' && in_array($field,['platforms','category']))
<p>{{ $rows->only(array_map(fn($id)=>'me.categories.'.trim($id),explode(',',$item[$field])))->pluck('title')->implode(' · ') ?: $item[$field] }}</p>
@elseif($field==='clip')
<video controls preload="metadata" src="/media/{{ $item[$field] }}" aria-label="{{ $item['title'] }}"></video>
@elseif($field==='credential')
<p>{{ $rows->get('me.credentials.'.$item[$field])['title']??'' }}</p>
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
@if(isset($item['doi']) && preg_match('~^10\.\d{4,9}/[^\s]+$~D',$item['doi']))
@php
$author=($item['authors']??'')==='Ahmed Mahmoud'?'Mahmoud, A.':($item['authors']??'');
$apa=$author.' ('.substr($item['date']??'n.d.',0,4).'). '.$item['title'].'. '.($item['publisher']??'').'. https://doi.org/'.$item['doi'];
@endphp
<div class="filters">
<button data-copy="{{ $item['doi'] }}">{{ $t('Copy','نسخ') }} DOI</button>
<button data-copy="{{ $apa }}">{{ $t('Copy','نسخ') }} APA</button>
<button data-copy="{{ App\Http\Controllers\PersonalController::references($item)[0] }}">{{ $t('Copy','نسخ') }} BibTeX</button>
</div>
@php
$concept=App\Support\PersonalCatalog::concept($item['doi']);
$versionDoi=array_search($concept,config('personal-dois'),true);
@endphp
@if($versionDoi)
<p><a href="https://doi.org/{{ $concept }}">{{ $t('All versions','جميع الإصدارات') }}</a> · <a href="https://doi.org/{{ $versionDoi }}">{{ $t('Published version','النسخة المنشورة') }}</a></p>
@endif
<h3>{{ $t('Source record','مرجع التقرير') }}</h3>
<p>{{ $item['authors']??'' }} · {{ $item['title'] }} · {{ $item['date']??'' }}
<a dir="ltr" href="https://doi.org/{{ $item['doi'] }}" rel="noopener noreferrer">DOI {{ $item['doi'] }} ↗</a></p>
@endif
@isset($item['zenodo'])<p><a class="original" href="{{ $item['zenodo'] }}" rel="noopener noreferrer">{{ $t('Read the original on Zenodo','قراءة البحث الأصلي على Zenodo') }} ↗</a></p>@endisset
@foreach($versions??[] as $locale=>$edition)
@if(isset($edition['pdf']) && $locale!==$item['locale'])<p><a href="/media/{{ $edition['pdf'] }}?download">PDF · {{ strtoupper($locale) }} ↓</a></p>@endif
@endforeach
<a href="/publications/{{ $item['slug'] }}/bib">BibTeX</a> · <a href="/publications/{{ $item['slug'] }}/ris">RIS</a>
<button data-copy="{{ $item['citation']??$item['title'] }}">{{ $t('Copy citation','نسخ الاقتباس') }}</button>
<button data-copy="{{ $canonical }}">{{ $t('Copy link','نسخ الرابط') }}</button>
@endif
@endif
@if($item && $items->count() && in_array($kind,['news','research']))
<h2>{{ $kind==='news'?$t('Related news','أخبار ذات صلة'):$t('Related research','أبحاث ذات صلة') }}</h2>
@endif
<div class="{{ in_array($section,['projects','news','memberships','publications'])?'shelves':'' }}{{ $section==='memberships'?' membership-shelves':'' }}">
@forelse($items as $entry)
@if($entry['kind']==='memberships')
<section class="glass credential"><h2><a href="{{ $path($entry) }}">{{ $entry['title'] }}</a></h2>@include('personal.identity',['compactIdentity'=>true])</section>
@continue
@endif
@if($entry['kind']==='timeline')<details><summary>{{ $entry['date']??'' }} · {{ $entry['title'] }}</summary>{{ $entry['summary']??'' }}</details>
@else
<a id="chapter-{{ $loop->iteration }}" class="result glass" href="{{ $path($entry) }}">@if($entry['kind']==='news')@include('personal.story',['compactStory'=>true])@elseif(isset($entry['cover']))<img width="100" alt="" src="/media/{{ $entry['cover'] }}">@elseif(isset($entry['screen']))<img width="180" alt="" src="{{ $asset.$entry['screen'] }}.png">@endif
@if($entry['kind']==='research')@include('personal.mark',['mark'=>$entry['icon']??'book-open'])<small>{{ $entry['date']??'' }} · {{ $entry['doi']??'' }}</small><br>@endif
<strong>{{ $entry['title'] }}</strong> <small>{{ strtoupper($entry['locale']) }}</small>
@if($entry['kind']==='projects' && isset($entry['stage']))<small> · {{ $ar?config('personal-options.'.$entry['stage'],$entry['stage']):$entry['stage'] }} {{ $entry['version']??'' }}</small>@endif<p>{{ $entry['summary']??'' }}</p></a>
@endif
@empty
@if(!$item || $kind==='areas')<p>{{ $t('No published entries to display.','لا توجد مواد منشورة للعرض.') }}</p>@endif
@endforelse
</div>
@if(isset($pager) && $pager->hasPages())
<nav class="filters" aria-label="{{ $t('Search pages','صفحات البحث') }}">
@if($pager->previousPageUrl())<a rel="prev" href="{{ $pager->previousPageUrl() }}">{{ $t('Previous','السابق') }}</a>@endif
@if($pager->nextPageUrl())<a rel="next" href="{{ $pager->nextPageUrl() }}">{{ $t('Next','التالي') }}</a>@endif
</nav>
@endif
@endif
</article>
@endif
