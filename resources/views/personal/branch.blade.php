@php
$ref=$rows->get($branch['target']??'');
$feed=$branch['feed']??'links';
$children=$nodes->get($branch['slug'],collect());
@endphp
<div class="limb {{ $branch['tone']??'' }}">
@if(($section??'')==='admin')
<a class="edit-branch" href="{{ $prefix }}?edit={{ $branch['key'] }}#edit">{{ $t('Edit','تعديل') }} · {{ $branch['title'] }}</a>
@endif
@if($ref && in_array($ref['kind'],['projects','research','memberships']))
@include('personal.leaf',['leaf'=>array_replace($ref,array_intersect_key($branch,array_flip(['title','summary','cover','symbol'])))])
@elseif(isset($branch['url']))
<a href="{{ $branch['url'] }}">
@if(isset($branch['cover']))<img src="/media/{{ $branch['cover'] }}" alt="">
@elseif(in_array($branch['symbol']??'',['youtube','github','x','facebook']))
<img src="{{ $asset.$branch['symbol'] }}.svg" class="{{ $branch['symbol'] }}" alt="">
@else {{ $branch['symbol']??'🌐' }} @endif {{ $branch['title'] }}</a>
@else
<details @if(!$depth) open @endif>
<summary>@isset($branch['cover'])<img src="/media/{{ $branch['cover'] }}" alt="">@endisset {{ $branch['symbol']??'🌿' }} {{ $branch['title'] }}</summary>
@foreach($children as $child)
@include('personal.branch',['branch'=>$child,'depth'=>$depth+1])
@endforeach
@if($feed==='memberships')
@foreach($rows->where('kind','memberships') as $leaf)
@include('personal.leaf')
@endforeach
@elseif(in_array($feed,['projects','research']))
@foreach($rows->where('kind',$feed==='research'?'areas':'categories') as $category)
@php($leaves=$rows->where('kind',$feed)->filter(fn($r)=>in_array($category['slug'],array_map('trim',explode(',',($r['category']??'').','.($r['platforms']??'').','.($r['secondary']??''))),true)))
@if($leaves->isNotEmpty())
<details class="limb">
<summary>@if(in_array($category['slug'],['android','windows']))
<img class="os-{{ $category['slug'] }}" src="{{ $asset.$category['slug'] }}.svg" alt="">
@else {{ ['web'=>'🌐','cloud'=>'☁️','nuclear'=>'⚛️','ai'=>'🧠','water'=>'💧','aviation'=>'✈️','green'=>'🌱','strategy'=>'📊','sovereignty'=>'🛡️'][$category['slug']]??'📚' }} @endif {{ $category['title'] }}</summary>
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
