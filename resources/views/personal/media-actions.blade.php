@php($action=$prefix.'/media/'.substr($file->key,6).'#files')
<details class="wide">
<summary>{{ $t('Edit file','تعديل الملف') }}</summary>
<form method="post" action="{{ $action }}" class="grid">@csrf
@foreach(['folder'=>'المجلد','alt_ar'=>'النص العربي البديل','alt_en'=>'النص الإنجليزي البديل'] as $key=>$label)
<label>{{ $t(ucfirst(str_replace('_',' ',$key)),$label) }}<input name="{{ $key }}" value="{{ $info[$key]??'' }}"></label>
@endforeach
<button name="action" value="details">{{ $t('Save metadata','حفظ البيانات') }}</button>
<button name="action" value="{{ $file->is_published?'private':'public' }}" data-confirm="{{ $t('Change file access?','تغيير إتاحة الملف؟') }}">{{ $file->is_published?$t('Revoke public access','إلغاء الإتاحة العامة'):$t('Make public by URL','إتاحة الملف للعامة بالرابط') }}</button>
<button name="action" value="delete" data-confirm="{{ $t('Permanently delete this file?','حذف الملف نهائيًا؟') }}">{{ $t('Delete file','حذف الملف') }}</button>
</form>
@if(str_starts_with($info['mime'],'image/') && function_exists('imagewebp'))
<form method="post" action="{{ $action }}" class="grid crop">@csrf
<img class="wide cover" src="/media/{{ substr($file->key,6) }}" alt="{{ $info['alt_'.$lang]??'' }}" loading="lazy">
@foreach(['width'=>['العرض',800],'height'=>['الارتفاع',450],'x'=>['الموضع الأفقي %',50],'y'=>['الموضع الرأسي %',50],'span'=>['حجم منطقة القص %',100]] as $key=>[$label,$value])
<label>{{ $t(ucfirst($key),$label) }}<input name="{{ $key }}" type="number" min="{{ $value>100?32:($key==='span'?1:0) }}" max="{{ $value>100?3000:($key==='span'?100:99) }}" value="{{ $value }}" required></label>
@endforeach
<button name="action" value="crop">{{ $t('Save private WebP copy','حفظ نسخة WebP خاصة') }}</button></form>
@endif
</details>
