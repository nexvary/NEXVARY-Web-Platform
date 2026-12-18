@php
$images=[];
if(isset($item['cover'])) $images['/media/'.$item['cover']]=$item['title'];
elseif(isset($item['screen'])) $images[$asset.$item['screen'].'.png']=$item['title'];
if(in_array($item['screen']??'',['net','food','tower'],true)) $images[$asset.$item['screen'].'2.png']=$item['title'];
foreach(explode(',',$item['gallery']??'') as $hash) {
    if(isset($gallery[$hash])) $images['/media/'.$hash]=$gallery[$hash]['alt_'.$lang]??$item['title'];
}
@endphp
@if($images)
<section class="project-images" aria-label="{{ $t('Screenshots','صور المشروع') }}">
@foreach($images as $url=>$alt)
<a href="{{ $url }}" aria-label="{{ $t('Enlarge','تكبير') }} · {{ $alt }} · {{ $loop->iteration }}">
<img src="{{ $url }}" alt="{{ $alt }}" @if(!$loop->first) loading="lazy" @endif>
</a>
@endforeach
<dialog aria-label="{{ $item['title'] }}">
<div class="viewer-tools">
<button type="button" data-close>{{ $t('Close','إغلاق') }} ×</button>
@if(count($images)>1)<button type="button" data-step="-1">{{ $t('Previous','السابق') }}</button>
<output aria-live="polite"></output>
<button type="button" data-step="1">{{ $t('Next','التالي') }}</button>@endif
<button type="button" data-zoom aria-pressed="false">{{ $t('Zoom','تكبير') }} 2×</button>
</div>
<div class="viewer-image"><img alt=""></div>
</dialog>
</section>
@endif
