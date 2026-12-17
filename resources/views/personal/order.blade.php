@php
$available=config('portfolio.orders.'.$field);
$enabled=explode(',',$value?:(config('portfolio.default_'.$field)??implode(',',$available)));
@endphp
<span class="order-fields">
<input type="hidden" name="{{ $locale }}[{{ $field }}]" value="{{ implode(',',$enabled) }}">
@foreach(array_unique([...$enabled,...$available]) as $key)
<span draggable="true"><input type="checkbox" value="{{ $key }}" @checked(in_array($key,$enabled)) aria-label="{{ $key }}">
{{ $field==='hero_order'?($locale==='ar'?config('personal-fields.'.$key):ucfirst($key)):($field==='menu'?($locale==='ar'?config('personal-fields.nav_'.$key):ucfirst($key)):config('portfolio.types.'.$key.'.'.(int)($locale==='ar'))) }}
<button type="button" aria-label="{{ $t('Move up','تحريك لأعلى') }}">↑</button>
<button type="button" aria-label="{{ $t('Move down','تحريك لأسفل') }}">↓</button></span>
@endforeach
</span>
