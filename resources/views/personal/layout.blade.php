@php
$ar = app()->isLocale('ar');
$lang = app()->getLocale();
$t = fn($en,$arabic) => $ar ? $arabic : $en;
$gallery=isset($item['gallery']) ? Illuminate\Support\Facades\DB::table('content_blocks')->where('is_published',true)->whereIn('key',array_map(fn($s)=>'asset.'.$s,explode(',',$item['gallery'])))->get()->mapWithKeys(fn($f)=>[substr($f->key,6)=>json_decode($f->body,true)]) : [];
$base = config('app.url');
$asset = '/assets/personal/';
$path = fn($row) => App\Http\Controllers\PersonalController::path($row);
$nav = ['home'=>$t('Home','الرئيسية'),'about'=>$t('About','نبذة عني'),'research'=>$t('Research','الأبحاث'),'projects'=>$t('Projects','المشروعات'),'publications'=>$t('Research library','مكتبة الأبحاث'),'contact'=>$t('Contact','تواصل')];
$seal=isset($site['seal'])?'/media/'.$site['seal']:$asset.'tughra.webp';
$nav+=['news'=>$t('Nuclear Research News','أخبار الأبحاث النووية'),'memberships'=>$t('Scientific & Professional Memberships','العضويات العلمية والمهنية'),'achievements'=>$t('Achievements','الإنجازات'),'profiles'=>$t('Profiles','الحسابات')];
foreach($nav as $key=>$label) $nav[$key]=$site['nav_'.$key]??$label;
$menu=array_values(array_unique(array_intersect(explode(',',$site['menu']??config('portfolio.default_menu')),array_keys($nav))));
$navGroups=[];
foreach($menu as $key) {
    $group=match($key) {
        'achievements','memberships','profiles'=>'about',
        'research','news'=>'publications',
        default=>$key,
    };
    $navGroups[$group][]=$key;
}
$projectPlatforms=['windows'=>$t('Windows','ويندوز'),'android'=>$t('Android','أندرويد'),'web'=>$t('Web applications','تطبيقات الويب'),'cloud'=>$t('Cloud systems','الأنظمة السحابية')];
$seo=$section==='home'?$site:($item??[]);
$name = $site['title'] ?? $t('Ahmed Mahmoud','أحمد محمود');
$title = $item['title'] ?? $nav[$section] ?? $t('Portfolio','الملف المهني');
$desc = $seo['seo_description'] ?? $item['summary'] ?? $bio['summary'] ?? $name;
$canonical = $base.request()->getPathInfo().'?lang='.($item['locale']??$lang);
$metaTitle=$seo['seo_title']??($section==='home'?$name:$title.' · '.$name);
$schema = ['@context'=>'https://schema.org','@type'=>match($section){'home'=>'ProfilePage','publications'=>$item?'ScholarlyArticle':'CollectionPage','projects'=>$item?'SoftwareApplication':'CollectionPage',default=>'CreativeWork'},'name'=>$section==='home'?$name:$title,'description'=>$desc,'url'=>$canonical,'inLanguage'=>$lang];
$schema['image']=$base.(isset($seo['cover'])?'/media/'.$seo['cover']:$asset.'panorama.png');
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
<link rel="icon" href="{{ $asset }}favicon.webp">
<script defer src="{{ $asset }}tree.js"></script>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $metaTitle }} | me.nexvary.com</title>
<meta name="description" content="{{ $desc }}">
<link rel="canonical" href="{{ $canonical }}">
@foreach(isset($versions)&&$versions->count()?$versions->keys():['en','ar'] as $code)<link rel="alternate" hreflang="{{ $code }}" href="{{ $base.request()->getPathInfo() }}?lang={{ $code }}">@endforeach
<meta property="og:title" content="{{ $metaTitle }}"><meta property="og:description" content="{{ $desc }}">
<meta property="og:image" content="{{ $base.(isset($seo['cover'])?'/media/'.$seo['cover']:$asset.'panorama.png') }}"><meta property="og:url" content="{{ $canonical }}">
@if(isset($preview) || in_array($section,['admin','portfolio','search']) || !App\Support\PublicIndexing::enabled())<meta name="robots" content="noindex,nofollow">@endif
<script nonce="{{ Vite::cspNonce() }}" type="application/ld+json">{!! json_encode($schema,JSON_HEX_TAG|JSON_HEX_AMP) !!}</script>
<link rel="stylesheet" href="{{ $asset }}me.css">
<link rel="stylesheet" href="{{ $asset }}showcase.css">
<link rel="stylesheet" href="{{ $asset }}tree.css">
<link rel="stylesheet" href="{{ $asset }}studio.css">
<link rel="stylesheet" href="{{ $asset }}executive.css?v=64">
<style nonce="{{ Vite::cspNonce() }}">body {
@if(isset($site['ink']))--ink:{{ $site['ink'] }};@endif
@if(isset($site['accent']))--accent:{{ $site['accent'] }};@endif
@if(isset($site['font']))--reading:{{ $site['font'] }};@endif
@if(isset($site['heading_font']))--heading:{{ $site['heading_font'] }};@endif
}</style>
@if(isset($site['accent']))<style nonce="{{ Vite::cspNonce() }}">:root{--gold:{{ $site['accent'] }}}</style>@endif
<script defer src="{{ $asset }}me.js?v=64"></script>
</head>
<body class="{{ $preview['theme']??'light' }}" data-lighting="{{ $site['lighting']??'Full' }}" data-preview="{{ isset($preview)?'yes':'no' }}">
<a class="skip-content" href="#content">{{ $t('Skip to content','انتقل إلى المحتوى') }}</a>
<header class="executive-header">
<a class="brand" href="/"><img class="brand-seal" width="56" height="42" src="{{ isset($site['seal'])?$seal:(isset($site['logo'])?'/media/'.$site['logo']:$seal) }}" alt=""><span>{{ $site['brand']??$name }}</span></a>
<button type="button" id="menu" aria-controls="nav" aria-expanded="false" aria-label="{{ $t('Menu','القائمة') }}">☰</button>
<nav id="nav" aria-label="{{ $t('Main navigation','التنقل الرئيسي') }}">
@foreach($navGroups as $group=>$entries)
@php
$primary=in_array($group,$entries,true)?$group:$entries[0];
$label=$group==='publications' && $primary==='publications' && in_array($nav[$primary],[$t('Research library','مكتبة الأبحاث'),$t('Research Library','مكتبة الأبحاث')],true)?$t('Research','الأبحاث'):$nav[$primary];
$active=in_array($section,$entries,true);
@endphp
@if(count($entries)>1 || $group==='projects')
<details class="nav-group" @if($active) data-current @endif>
<summary>@include('personal.mark',['mark'=>$site['icon_'.$primary]??config('portfolio.navigation.'.$primary)]) <span>{{ $label }}</span><span class="nav-chevron" aria-hidden="true">⌄</span></summary>
<div class="nav-dropdown">
@foreach($entries as $key)
<a href="{{ $key==='home'?'/':'/'.$key }}" @if($section===$key) aria-current="page" @endif>@include('personal.mark',['mark'=>$site['icon_'.$key]??config('portfolio.navigation.'.$key)]) <span>{{ $nav[$key] }}</span></a>
@endforeach
@if($group==='projects')
@foreach($projectPlatforms as $key=>$platform)
<a href="/projects?category={{ $key }}">{{ $platform }}</a>
@endforeach
@endif
</div>
</details>
@else
<a href="{{ $primary==='home'?'/':'/'.$primary }}" @if($active) aria-current="page" @endif>@include('personal.mark',['mark'=>$site['icon_'.$primary]??config('portfolio.navigation.'.$primary)]) <span>{{ $label }}</span></a>
@endif
@endforeach
</nav>
<div class="langs"><button type="button" id="palette" aria-label="{{ $t('Light mode','المظهر النهاري') }}" aria-pressed="false">☼</button>
<a class="language-switch" href="{{ request()->fullUrlWithQuery(['lang'=>$ar?'en':'ar']) }}" lang="{{ $ar?'en':'ar' }}" aria-label="{{ $t('Arabic','English') }}">{{ $ar?'EN':'العربية' }}</a>
<a href="/search" aria-label="{{ $t('Search','بحث') }}"><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg></a></div>
</header>
<main id="content" tabindex="-1">
@if($errors->any())<div role="alert">{{ $errors->first() }}</div>@endif
@include($section==='admin'?(($contributor??false)?'personal.submission':'personal.editor'):'personal.content')
</main>
@if($section!=='admin')
@include('personal.footer')

@endif
</body></html>
