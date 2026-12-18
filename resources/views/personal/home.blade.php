@php
$panorama = isset($site['reactor']) ? ($site['reactor']==='photo'?$asset.'reactor.webp':'/media/'.$site['reactor']) : (isset($site['lab'])?'/media/'.$site['lab']:$asset.'panorama.png');
$arrow=$ar?'←':'→';
@endphp
<section class="panorama">
@if(($site['reactor_visibility']??'')!=='Hidden' && ($site['lab_visibility']??'')!=='Hidden')
<img src="{{ $panorama }}" fetchpriority="high" alt="{{ $t('Illustration of a research reactor','صورة توضيحية لمفاعل أبحاث') }}">
@endif
<div class="intro">
@foreach(array_unique(explode(',',$site['hero_order']??'title,summary,specialties')) as $part)
@if($part==='title')
<h1>{{ $site['headline']??($name===$t('Ahmed Mahmoud','أحمد محمود')?$t('From Research to Innovation','من البحث إلى الابتكار'):$name) }}</h1>
@elseif($part==='summary')
<p>{{ str_replace('|',' • ',$site['summary']??'') }}</p>
@elseif($part==='specialties')
@isset($site['specialties'])<p>{{ str_replace('|',' • ',$site['specialties']) }}</p>@else<p>{{ $t('Independent Researcher • Technology Strategist • Entrepreneur','باحث مستقل • استراتيجي تقني • رائد أعمال') }}</p>@endisset
@endif
@endforeach
<div class="actions"><a href="/projects">{{ $t('Explore my work','استكشف مشاريعي') }}　{{ $arrow }}</a>
<a href="/publications">@include('personal.mark',['mark'=>'book-open']) {{ $t('View research','اطلع على الأبحاث') }}</a></div>
</div>
</section>
<div class="wisdom">
<span>{{ $site['motto']??$t('However much we learn, the journey of knowledge never ends.','مهما بلغ الإنسان من المعرفة، يظل العلم رحلة لا تنتهي') }}</span>
<span>{{ $site['verse']??$t('“Above every possessor of knowledge is one more knowing.” (Yusuf 12:76)','﴿وَفَوْقَ كُلِّ ذِي عِلْمٍ عَلِيمٌ﴾ (سورة يوسف، الآية 76)') }}</span>
</div>
<div class="showcase">
@foreach(array_unique(explode(',',$site['sections']??config('portfolio.default_sections'))) as $block)
@php
$cards=$rows->where('kind',$block)->where('featured',true)->take(min($site['limit']??12,$block==='research'?6:12))->values();
$dest=['research'=>'publications','areas'=>'research'][$block]??$block;
$heading=['projects'=>$t('Selected Projects','مشاريع مختارة'),'research'=>$t('Scientific Research','الأبحاث العلمية'),'achievements'=>$t('Credentials','الإنجازات والخبرات')];
@endphp
@if($block==='about' && $bio)
<a class="brief" href="/about"><h2>{{ $bio['title'] }}</h2>{{ $bio['summary']??'' }}</a>
@elseif($cards->count() || in_array($block,['projects','research']))
<section class="collection">
<div class="section-title"><h2>{{ $site[$block.'_heading']??$heading[$block]??config('portfolio.types.'.$block.'.'.(int)$ar) }}</h2>
<a href="/{{ $dest }}">{{ $block==='projects'?$t('View all projects','عرض جميع المشاريع'):$nav[$dest] }} {{ $arrow }}</a></div>
@isset($site[$block.'_text'])<p>{{ $site[$block.'_text'] }}</p>@endisset
<div class="tiles {{ $block }}-tiles">
@if($block==='research')
@php
$tiles=$cards->map(fn($row)=>[$row,false]);
foreach($cards->sortBy(fn($row)=>$row['theme_position']??7) as $row) {
    if($tiles->count()>=6) break;
    if(!empty($row['theme_title'])) {
        $index=min($tiles->count(),($row['theme_position']??7)-1);
        $tiles->splice($index,0,[[$row,true]]);
    }
}
@endphp
@foreach($tiles as [$card,$theme])
<a class="tile paper" href="{{ $path($card) }}{{ $theme?'#abstract':'' }}">
@include('personal.mark',['mark'=>$theme?($card['theme_icon']??'sun'):($card['icon']??'atom')])
<div><small>{{ $theme?$t('Research theme','محور بحثي'):$t('Research','بحث') }}</small>
<h3>{{ $theme?$card['theme_title']:($card['card_title']??$card['title']) }}</h3>
<p>{{ $theme?($card['theme_summary']??''):($card['summary']??'') }}</p>
<b>{{ $t('Read overview','اقرأ التفاصيل') }} {{ $arrow }}</b></div></a>
@endforeach
@else
@foreach($cards as $card)
<a class="tile" href="{{ $path($card) }}">
@if(isset($card['cover']))<img loading="lazy" alt="" src="/media/{{ $card['cover'] }}">
@elseif(isset($card['screen']))<img alt="{{ $card['title'] }}" src="{{ $asset.$card['screen'] }}.png">
@elseif($block==='areas' && in_array($card['slug'],['ai','water','nuclear','green','strategy']))<img alt="" src="{{ $asset.$card['slug'] }}.{{ $card['slug']==='strategy'?'svg':'webp' }}">
@else @include('personal.mark',['mark'=>$card['icon']??'layers']) @endif
<div><h3>{{ $card['title'] }}</h3><p>{{ $card['summary']??'' }}</p></div>
@if($block==='projects')<b>{{ $arrow }}</b>@endif
</a>
@endforeach
@endif
@if($cards->isEmpty())<p>{{ $t('No published entries to display.','لا توجد مواد منشورة للعرض.') }}</p>@endif
</div>
</section>
@endif
@endforeach
</div>
