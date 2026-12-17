@php
$ar = app()->isLocale('ar');
$lang = app()->getLocale();
$t = fn($en,$arabic) => $ar ? $arabic : $en;
$gallery=isset($item['gallery']) ? Illuminate\Support\Facades\DB::table('content_blocks')->where('is_published',true)->whereIn('key',array_map(fn($s)=>'asset.'.$s,explode(',',$item['gallery'])))->get()->mapWithKeys(fn($f)=>[substr($f->key,6)=>json_decode($f->body,true)]) : [];
$base = config('app.url');
$asset = '/assets/personal/';
$path = fn($row) => App\Http\Controllers\PersonalController::path($row);
$nav = ['home'=>$t('Home','الرئيسية'),'about'=>$t('About','نبذة عني'),'research'=>$t('Research','الأبحاث'),'projects'=>$t('Projects','المشروعات'),'publications'=>$t('Publications','المنشورات'),'contact'=>$t('Contact','تواصل')];
$nav+=['achievements'=>$t('Achievements','الإنجازات'),'profiles'=>$t('Profiles','الحسابات')];
foreach($nav as $key=>$label) $nav[$key]=$site['nav_'.$key]??$label;
$menu=array_intersect(explode(',',$site['menu']??'home,about,research,projects,publications,contact'),array_keys($nav));
$seo=$section==='home'?$site:($item??[]);
$name = $site['title'] ?? $t('Ahmed Mahmoud','أحمد محمود');
$title = $item['title'] ?? $nav[$section] ?? $t('Portfolio','الملف المهني');
$desc = $seo['seo_description'] ?? $item['summary'] ?? $bio['summary'] ?? $name;
$canonical = $base.request()->getPathInfo().'?lang='.($item['locale']??$lang);
$metaTitle=$seo['seo_title']??($section==='home'?$name:$title.' · '.$name);
$schema = ['@context'=>'https://schema.org','@type'=>match($section){'home'=>'ProfilePage','publications'=>$item?'ScholarlyArticle':'CollectionPage','projects'=>$item?'SoftwareApplication':'CollectionPage',default=>'CreativeWork'},'name'=>$section==='home'?$name:$title,'description'=>$desc,'url'=>$canonical,'inLanguage'=>$lang];
$schema['image']=$base.(isset($seo['cover'])?'/media/'.$seo['cover']:$asset.'lab.webp');
if ($section==='publications' && $item) {
    if(isset($item['doi'])) $schema['identifier']=['@type'=>'PropertyValue','propertyID'=>'DOI','value'=>$item['doi']];
    if(isset($item['authors'])) $schema['author']=array_map(fn($author)=>['@type'=>'Person','name'=>trim($author)],explode(';',$item['authors']));
    foreach(['date'=>'datePublished','keywords'=>'keywords','abstract'=>'abstract','version'=>'version'] as $field=>$property) if(isset($item[$field])) $schema[$property]=$item[$field];
}
if ($section!=='home') $schema['breadcrumb']=['@type'=>'BreadcrumbList','itemListElement'=>[['@type'=>'ListItem','position'=>1,'name'=>$nav['home'],'item'=>$base.'/'],['@type'=>'ListItem','position'=>2,'name'=>$title,'item'=>$canonical]]];
if ($section==='home') $schema['mainEntity']=['@type'=>'Person','name'=>$name];
@endphp
<!doctype html>
<html lang="{{ $lang }}" dir="{{ $ar?'rtl':'ltr' }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $metaTitle }} | me.nexvary.com</title>
<meta name="description" content="{{ $desc }}">
<link rel="canonical" href="{{ $canonical }}">
@foreach(isset($versions)&&$versions->count()?$versions->keys():['en','ar'] as $code)<link rel="alternate" hreflang="{{ $code }}" href="{{ $base.request()->getPathInfo() }}?lang={{ $code }}">@endforeach
<meta property="og:title" content="{{ $metaTitle }}"><meta property="og:description" content="{{ $desc }}">
<meta property="og:image" content="{{ $base.(isset($seo['cover'])?'/media/'.$seo['cover']:$asset.'lab.webp') }}"><meta property="og:url" content="{{ $canonical }}">
@if(isset($preview) || in_array($section,['admin','portfolio','search']) || !App\Support\PublicIndexing::enabled())<meta name="robots" content="noindex,nofollow">@endif
<script nonce="{{ Vite::cspNonce() }}" type="application/ld+json">{!! json_encode($schema,JSON_HEX_TAG|JSON_HEX_AMP) !!}</script>
<link rel="stylesheet" href="{{ $asset }}me.css">
@if(isset($site['accent']))<style nonce="{{ Vite::cspNonce() }}">:root{--gold:{{ $site['accent'] }}}</style>@endif
<script defer src="{{ $asset }}me.js"></script>
</head>
<body class="{{ $preview['theme']??'dark' }}" data-lighting="{{ $site['lighting']??'Full' }}" data-preview="{{ isset($preview)?'yes':'no' }}">
<a class="skip-content" href="#content">{{ $t('Skip to content','انتقل إلى المحتوى') }}</a>
<header>
<a class="brand" href="/"><img src="{{ isset($site['logo'])?'/media/'.$site['logo']:'/assets/corporate/seal-nav.webp' }}" width="44" height="44" alt=""><span>{{ $site['brand']??'Nexvary' }}<small>{{ $name }}</small></span></a>
<button id="menu" aria-controls="nav" aria-expanded="false" aria-label="{{ $t('Menu','القائمة') }}">☰</button>
<nav id="nav">@foreach($menu as $key)<a href="{{ $key==='home'?'/':'/'.$key }}" @if($section===$key) aria-current="page" @endif>{{ $nav[$key] }}</a>@endforeach</nav>
<div class="langs"><button type="button" id="palette" aria-label="{{ $t('Light mode','المظهر النهاري') }}" aria-pressed="false">☼</button><a href="{{ request()->fullUrlWithQuery(['lang'=>'en']) }}">EN</a> | <a href="{{ request()->fullUrlWithQuery(['lang'=>'ar']) }}">العربية</a>
<a href="/search" aria-label="{{ $t('Search','بحث') }}"><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg></a></div>
</header>
<main id="content" tabindex="-1">
@if($errors->any())<div role="alert">{{ $errors->first() }}</div>@endif
@include($section==='admin'?(($contributor??false)?'personal.submission':'personal.editor'):'personal.content')
</main>
@if($section!=='admin')
<footer>
<svg class="waves" viewBox="0 0 1536 145" preserveAspectRatio="none" aria-hidden="true">
<defs><linearGradient id="line"><stop stop-color="#9f7839"/><stop offset=".25" stop-color="#ffe7aa"/><stop offset=".55" stop-color="#916626"/><stop offset=".8" stop-color="#ffda85"/><stop offset="1" stop-color="#d4af65"/></linearGradient></defs>
@for($i=0;$i<21;$i++)<path d="M-10 {{ 35+$i*5 }} C160 {{ 30+$i*6 }} 165 165 330 115 S590 {{ 177-$i*3 }} 835 115 S1040 {{ 60+$i*5 }} 1240 115 S1410 {{ 10+$i*7 }} 1550 {{ 30+$i*3 }}" fill="none" stroke="url(#line)" opacity="{{ 0.9-$i*.032 }}" stroke-width=".8"/>@endfor
</svg>
<span class="atom"><svg class="icon" aria-hidden="true"><use href="/assets/personal/icons.svg#Atom"/></svg></span><h2><svg class="icon" aria-hidden="true"><use href="/assets/personal/icons.svg#Handshake"/></svg> {{ $site['footer_title']??$t("Let’s Collaborate","لنتعاون") }}</h2>
<p>{{ $site['footer_text']??$t('I welcome research collaborations, technology partnerships and strategic initiatives in energy, water security and sustainable development.','أرحب بالتعاون البحثي والشراكات التقنية والمبادرات الاستراتيجية في الطاقة والأمن المائي والتنمية المستدامة.') }}</p>
<a class="gold" href="/contact"><svg class="icon" aria-hidden="true"><use href="/assets/personal/icons.svg#Mail"/></svg>　{{ $site['contact_label']??$t('Contact Me','تواصل معي') }}　→</a>
</footer>
@endif
</body></html>
