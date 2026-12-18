@php
$ref=$rows->get($branch['target']??'');
$feed=$branch['feed']??'links';
$children=$nodes->get($branch['slug'],collect());
@endphp
<div class="limb {{ $branch['tone']??'' }}">
@if($ref && in_array($ref['kind'],['projects','research']))
@include('personal.leaf',['leaf'=>$ref])
@elseif(isset($branch['url']))
<a href="{{ $branch['url'] }}">
@if(in_array($branch['symbol']??'',['youtube','github','x','facebook']))
<img src="{{ $asset.$branch['symbol'] }}.svg" class="{{ $branch['symbol'] }}" alt="">
@else {{ $branch['symbol']??'🌐' }} @endif {{ $branch['title'] }}</a>
@else
<details @if(!$depth) open @endif>
<summary>@isset($branch['cover'])<img src="/media/{{ $branch['cover'] }}" alt="">@endisset {{ $branch['symbol']??'🌿' }} {{ $branch['title'] }}</summary>
@foreach($children as $child)
@include('personal.branch',['branch'=>$child,'depth'=>$depth+1])
@endforeach
@if(in_array($feed,['projects','research']))
@foreach($rows->where('kind',$feed==='research'?'areas':'categories') as $category)
@php($leaves=$rows->where('kind',$feed)->filter(fn($r)=>in_array($category['slug'],array_map('trim',explode(',',($r['category']??'').','.($r['platforms']??''))),true)))
@if($leaves->isNotEmpty())
<details class="limb">
<summary>{{ $feed==='research'?'📚':'🗂️' }} {{ $category['title'] }}</summary>
@foreach($leaves as $leaf)
@include('personal.leaf')
@endforeach
</details>
@endif
@endforeach
@endif
</details>
@endif
</div>
