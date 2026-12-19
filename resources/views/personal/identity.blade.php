<div class="id-line">
@isset($entry['cover'])<img class="membership-logo" width="56" height="56" src="/media/{{ $entry['cover'] }}" alt="">
@elseif($entry['slug']==='orcid')<img class="membership-logo" width="56" height="56" src="{{ $asset }}orcid.svg" alt="ORCID">
@elseif(in_array($entry['slug'],['researcherid','indico'],true))<img class="membership-logo" width="56" height="56" src="{{ $asset }}identity-{{ $entry['slug'] }}.png" alt="">
@elseif($entry['slug']==='zenodo')<svg class="membership-logo" width="56" height="56" aria-hidden="true"><use href="{{ $asset }}brands.svg#zenodo"/></svg>
@else
<span class="membership-mark" aria-hidden="true">{{ match($entry['slug']) {'researcherid'=>'WoS','ieee-sight'=>'IEEE','indico'=>'Indico','region'=>'REGION','zenodo'=>'Zenodo',default=>'•'} }}</span>
@endisset
<div><strong dir="auto">{{ $entry['institution']??'' }}</strong>
<p class="membership-status">@foreach(['classification','standing','date','identifier'] as $key)
@isset($entry[$key])<bdi>{{ $t($entry[$key],config('personal-options.'.$entry[$key],$entry[$key])) }}</bdi>　@endisset
@endforeach</p></div></div>
@if(!empty($compactIdentity) && !empty($entry['summary']))<p class="membership-summary">{{ $entry['summary'] }}</p>@endif
<div class="direct">
@isset($entry['url'])<a href="{{ $entry['url'] }}" rel="noopener noreferrer">{{ $t('Official site','الموقع الرسمي') }} ↗</a>@endisset
@isset($entry['profile'])<a href="{{ $entry['profile'] }}" rel="noopener noreferrer">{{ $t('Public profile','الملف العام') }} ↗</a>@endisset
</div>
