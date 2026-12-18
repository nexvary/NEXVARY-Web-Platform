@php
$source=$rows->get('me.sources.'.($entry['source']??''));
$topic=$rows->get('me.topics.'.($entry['topic']??''));
@endphp
@if(isset($entry['cover'])||isset($entry['illustration']))
<img class="story-art" src="{{ isset($entry['cover'])?'/media/'.$entry['cover']:$asset.$entry['illustration'].'.webp' }}" alt="">
@endif
<small class="byline">{{ $topic['title']??'' }} · {{ $source['title']??'' }} · {{ $t('Edited','تحرير') }} {{ $entry['date']??'' }}</small>
@if(empty($compactStory))
@if(!isset($entry['cover']))<small>{{ $t('Illustrative image','صورة توضيحية') }}</small>@endif
@isset($entry['url'])<p><a class="original" href="{{ $entry['url'] }}" rel="noopener noreferrer">{{ $t('Original source','المصدر الأصلي') }} ↗</a></p>@endisset
@endif
