@php
$nodes=$rows->where('kind','nodes')->groupBy(fn($r)=>$r['parent']??'');
@endphp
@if($nodes->has(''))
<section class="atlas" aria-label="{{ $t('Achievement tree','شجرة الإنجازات') }}">
<div class="atlas-tools">
@foreach(['in'=>['+','Zoom in','تكبير'],'out'=>['−','Zoom out','تصغير'],'reset'=>['↺','Reset','إعادة الضبط'],'full'=>['⛶','Full screen','ملء الشاشة']] as $op=>[$glyph,$en,$arabic])
<button type="button" data-op="{{ $op }}" aria-label="{{ $t($en,$arabic) }}">{{ $glyph }}</button>
@endforeach
</div>
<div class="atlas-scroll" tabindex="0" role="region" aria-label="{{ $t('Explore branches','استكشاف الفروع') }}">
<div class="atlas-map">
<img class="atlas-root" src="{{ $seal }}" width="150" height="112" alt="{{ $name }}">
<div class="atlas-branches" dir="{{ $ar?'rtl':'ltr' }}">
@foreach($nodes->get('') as $node)
@include('personal.branch',['branch'=>$node,'depth'=>0])
@endforeach
</div></div></div>
<dialog aria-label="{{ $t('Details','التفاصيل') }}"><button type="button" aria-label="{{ $t('Close','إغلاق') }}">×</button><img alt=""><h2></h2><p></p><a>{{ $t('View details','عرض التفاصيل') }} ←</a></dialog>
</section>
@endif
