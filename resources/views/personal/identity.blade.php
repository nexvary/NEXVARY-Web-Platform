<div class="id-line">
@isset($entry['cover'])<img width="72" src="/media/{{ $entry['cover'] }}" alt="">
@elseif($entry['slug']==='orcid')<img width="64" src="{{ $asset }}orcid.svg" alt="ORCID">@endisset
<div><strong dir="auto">{{ $entry['institution']??'' }}</strong>
<p>@foreach(['classification','standing','date','identifier'] as $key)
@isset($entry[$key])<bdi>{{ $t($entry[$key],config('personal-options.'.$entry[$key],$entry[$key])) }}</bdi>　@endisset
@endforeach</p></div></div>
<div class="direct">
@isset($entry['url'])<a href="{{ $entry['url'] }}">{{ $t('Official site','الموقع الرسمي') }} ↗</a>@endisset
@isset($entry['profile'])<a href="{{ $entry['profile'] }}">{{ $t('Verify profile','التحقق من الملف') }} ↗</a>@endisset
</div>
