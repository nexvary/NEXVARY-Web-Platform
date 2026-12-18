@php
$profiles=$rows->where('kind','profiles')->where('featured',true)->keyBy('slug');
$links=[
    'github'=>['GitHub','https://github.com/nexvary'],
    'orcid'=>['ORCID','https://orcid.org/0009-0004-6718-2360'],
    'zenodo'=>['Zenodo','https://zenodo.org/search?q=metadata.creators.person_or_org.identifiers.identifier%3A%220009-0004-6718-2360%22'],
];
@endphp
<footer class="endbar">
<a href="/">{{ $site['brand']??$name }}</a>
@foreach($menu as $key)<a href="{{ $key==='home'?'/':'/'.$key }}">{{ $nav[$key] }}</a>@endforeach
<div class="social">
@foreach($links as $id=>[$label,$url])
<a href="{{ $profiles->get($id)['url']??$url }}" rel="me noopener noreferrer">
<svg width="22" height="22" aria-hidden="true" class="brand-{{ $id }}"><use href="{{ $asset }}brands.svg#{{ $id }}"/></svg>{{ $label }}</a>
@endforeach
<a href="mailto:{{ $site['contact_email']??'founder@nexvary.com' }}">@include('personal.mark',['mark'=>$site['icon_contact']??'mail']) {{ $site['contact_label']??$t('Email','البريد الإلكتروني') }}</a>
</div>
@foreach($profiles->except(array_keys($links)) as $profile)
<a href="{{ $profile['url']??$path($profile) }}">{{ $profile['title'] }}</a>
@endforeach
@if(isset($site['footer_title'])||isset($site['footer_text']))<div><strong>{{ $site['footer_title']??'' }}</strong> {{ $site['footer_text']??'' }}</div>@endif
</footer>
