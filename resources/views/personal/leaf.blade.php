@php($image=isset($leaf['cover'])?'/media/'.$leaf['cover']:(isset($leaf['screen'])?$asset.$leaf['screen'].'.png':($leaf['key']==='me.memberships.orcid'?$asset.'orcid.svg':'')))
<a class="atlas-leaf" href="{{ $path($leaf) }}" data-text="{{ $leaf['summary']??'' }}" data-image="{{ $image }}">
@if($image)<img loading="lazy" src="{{ $image }}" alt="">@else<span aria-hidden="true">{{ $leaf['symbol']??'📄' }}</span>@endif
<span class="leaf-title">{{ $leaf['title'] }}</span>
</a>
