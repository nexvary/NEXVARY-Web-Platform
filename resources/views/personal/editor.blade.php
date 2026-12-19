@php
$prefix='/'.config('nexvary.admin_prefix');
$current=$edit->first()??[];
$list=App\Support\PersonalCatalog::localized($groups);
$types=config('portfolio.types');
$duplicate=request()->boolean('duplicate');
@endphp
<article class="panel">
<div class="filters"><h1>{{ $t('Portfolio studio','إدارة الموقع الشخصي') }}</h1>
<a href="/portfolio">{{ $t('Private portfolios','ملفات التقديم الخاصة') }}</a>
<form method="post" action="/{{ config('fortify.prefix') }}/logout">@csrf<button>{{ $t('Sign out','خروج') }}</button></form></div>
@if(session('saved')||session('password_changed'))<p role="status">{{ $t('Saved','تم الحفظ') }}</p>@endif
<div class="metrics">
@foreach([[$list->count(),'Entries','السجلات'],[$list->where('status','published')->count(),'Published','المنشور'],[$messages->total(),'Messages','الرسائل'],[round(100*$groups->filter(fn($r)=>$r->count()===2)->count()/max(1,$groups->count())).'%','Bilingual titles','عناوين باللغتين']] as [$number,$en,$arabic])
<div class="glass"><h2>{{ $number }}</h2>{{ $t($en,$arabic) }}</div>
@endforeach
</div>
@if($kind==='nodes')
<details class="tree-preview"><summary>{{ $t('Explore published tree','استعراض الشجرة المنشورة') }}</summary>
@include('personal.tree',['rows'=>$list->where('status','published')])
</details>
@endif
<div class="studio">
<aside>
@foreach($types as $key=>$labels)<a @if($kind===$key) aria-current="page" @endif href="{{ $prefix }}?kind={{ $key }}">{{ $labels[(int)$ar] }}</a>@endforeach
<a href="#files">{{ $t('Media library','الوسائط') }}</a><a href="#messages">{{ $t('Messages','الرسائل') }}</a>
<a href="{{ $prefix }}?edit=me.site.home#edit">{{ $t('Menus, theme & SEO','القوائم والمظهر ومحركات البحث') }}</a>
<a href="#languages">{{ $t('Translation coverage','اكتمال الترجمة') }}</a>
<a href="#analytics">{{ $t('Analytics','التحليلات') }}</a>
<a href="{{ route('backup.index') }}">{{ $t('Backup & Storage Health','النسخ الاحتياطية وصحة التخزين') }}</a>
<a href="#updates">{{ $t('Updates','التحديثات') }}</a>
<a href="#accounts">{{ $t('Users & permissions','المستخدمون والصلاحيات') }}</a>
<a href="#access">{{ $t('Two-factor & passkeys','المصادقة ومفاتيح المرور') }}</a>
<a href="#archives">{{ $t('Backup & restore','النسخ والاستعادة') }}</a>
<a href="#versions">{{ $t('History','سجل الإصدارات') }}</a><a href="#security">{{ $t('Security & audit','الأمان والتدقيق') }}</a>
</aside>
<div>
<h2>{{ $types[$kind][(int)$ar] }}</h2>
@if($kind==='projects')
<form method="post" action="{{ $prefix }}/repository">@csrf
<p>{{ $t('Private repositories create a blank draft. Enter only approved public information.','تنشئ المستودعات الخاصة مسودة فارغة. أدخل فقط ما أُجيز نشره.') }}</p>
@if(session('repositories'))
<label>GitHub · Nexvary <select name="repository" required>
@foreach(session('repositories') as $repo)<option>{{ $repo }}</option>@endforeach
</select></label>
<button>{{ $t('Import draft','استيراد مسودة') }}</button>
@endif
</form>
<form method="post" action="{{ $prefix }}/repository">@csrf
<label>{{ $t('Page','الصفحة') }} <input type="number" name="page" min="1" max="100" value="{{ session('repo_page',1) }}"></label>
<button>{{ $t('List GitHub repositories','عرض مستودعات GitHub') }}</button>
</form>
@endif
@if($kind==='achievements')
<div class="filters">@foreach(['Certificate','Membership','Conference','Award'] as $type)
<a href="{{ $prefix }}?kind=achievements&amp;type={{ $type }}#edit">{{ $t($type,config('personal-options.'.$type)) }}</a>
@endforeach</div>
@endif
<input id="filter"  placeholder="{{ $t('Filter records','تصفية السجلات') }}" aria-label="{{ $t('Filter records','تصفية السجلات') }}">
<form action="{{ $prefix }}/batch" method="post" id="batch">@csrf
<div id="records">
@foreach($list->where('kind',$kind) as $entry)
<div class="record" draggable="true"><input type="checkbox" name="keys[]" value="{{ $entry['key'] }}" aria-label="{{ $entry['title'] }}"><a href="{{ $prefix }}?edit={{ $entry['key'] }}#edit">{{ $entry['title'] }}</a>
<span class="moves"><button type="button" data-shift="-1" aria-label="{{ $t('Move up','تحريك لأعلى') }}">↑</button><button type="button" data-shift="1" aria-label="{{ $t('Move down','تحريك لأسفل') }}">↓</button></span>
<small>{{ $entry['key'] }} @isset($entry['publish_at']) · {{ $entry['publish_at'] }} UTC @endisset · {{ $t($entry['status'],config('personal-options.'.$entry['status'])) }}</small>
@if(!in_array($kind,['site','about']))<a href="{{ $prefix }}?edit={{ $entry['key'] }}&duplicate=1#edit">{{ $t('Duplicate','نسخ') }}</a>@endif</div>
@endforeach
</div>
@if($list->where('kind',$kind)->count()>1)
<button name="operation" value="reorder">{{ $t('Save drag order','حفظ ترتيب السحب') }}</button>
<button name="operation" value="draft">{{ $t('Unpublish selected','إلغاء نشر المحدد') }}</button>
<button name="operation" value="archived">{{ $t('Archive selected','أرشفة المحدد') }}</button>
@endif
</form>
@if($kind==='research')
@if(session('choices'))
<form method="post" action="{{ $prefix }}/import">@csrf
<label>{{ $t('Choose a DOI for review','اختر بحثًا للمراجعة') }}<select name="identifier">
@foreach(session('choices') as $choice)
@if($choice['doi'])<option value="{{ $choice['doi'] }}">{{ $choice['title'] }}</option>@endif
@endforeach
</select></label><button>{{ $t('Review metadata','مراجعة البيانات') }}</button>
</form>
@endif
<form class="filters" action="{{ $prefix }}/import" method="post">@csrf<input required name="identifier" placeholder="DOI / Zenodo ID / ORCID"><button>{{ $t('Import for review','استيراد للمراجعة') }}</button></form>
@endif
<form id="edit" method="post" action="{{ $prefix }}/save">
@csrf
<h2>{{ $edit->count()&&!$duplicate?$t('Edit','تعديل'):$t('New entry','سجل جديد') }}</h2>
<input type="hidden" name="kind" value="{{ $kind }}"><input type="hidden" name="original" value="{{ $duplicate?'':($current['key']??'') }}">
<div class="grid">
<label>{{ $t('Slug','معرّف الرابط') }}<input name="slug" dir="ltr" pattern="[a-zA-Z0-9-]+" @readonly(!$duplicate && $edit->count()) @required($kind!=='achievements') value="{{ $duplicate?'':($current['slug']??'') }}"></label>
<label>{{ $t('Order','الترتيب') }}<input type="number" name="position" value="{{ $current['position']??1 }}" min="0" max="9999"></label>
<label>{{ $t('Visibility','حالة العرض') }}<select name="status">@foreach(['draft'=>'مسودة','published'=>'منشور','archived'=>'مؤرشف','deleted'=>'حذف'] as $status=>$arabic)
@if($kind!=='portfolio'||$status!=='published')<option value="{{ $status }}" @selected(!$duplicate && ($current['status']??'draft')===$status)>{{ $t($status,$arabic) }}</option>@endif
@endforeach</select></label>
<label><input type="checkbox" name="featured" value="1" @checked($current['featured']??false)> {{ $t('Feature on homepage','تمييز على الرئيسية') }}</label>
</div>
@if($kind==='memberships')<p>{{ $t('Use the other language for Institution. Only attach public, redacted proof. Check the classification and public verification link.','اكتب اسم المؤسسة باللغة الأخرى وأرفق إثباتًا عامًا منزوع البيانات الشخصية فقط. راجع الصفة ورابط التحقق.') }}</p>@endif
@if($kind==='news')<p>{{ $t('Use the original article URL. Set Published and a future UTC time to schedule both translations. Date is the editorial date.','ضع رابط المقال الأصلي. اختر منشورًا وموعدًا مستقبليًا بالتوقيت العالمي لجدولة الترجمتين. التاريخ هو تاريخ التحرير.') }}</p>@endif
@if($kind==='site')<p>{{ $t('Separate specialties with |. Open a preview to see edits as you type. Use the arrows to order visible sections.','افصل التخصصات بالرمز | وافتح المعاينة لرؤية التعديلات أثناء الكتابة. استخدم الأسهم لترتيب الأقسام الظاهرة.') }}</p>@endif
@if($kind==='portfolio')<p>{{ $t('Select published entries for each language.','اختر السجلات المنشورة لكل لغة.') }}</p>@endif
<div class="grid">
@foreach(['en','ar'] as $locale)
<div dir="{{ $locale==='ar'?'rtl':'ltr' }}">
<h3>{{ App\Support\PublicLocales::labels()[$locale] }}</h3>
@foreach(App\Support\PersonalCatalog::fields($kind) as $field)
@php($value=old($locale.'.'.$field,$edit->get($locale)[$field]??''))
<label>{{ $locale==='ar'?config('personal-fields.'.$field,$field):ucfirst(str_replace('_',' ',$field)) }}
@if(in_array($field,['sections','menu','hero_order']))
@include('personal.order')
@elseif($field==='accent')<input name="{{ $locale }}[accent]" type="color" value="{{ $value?:'#eaca83' }}">
@elseif($field==='selection'||$field==='related')
<input type="hidden" name="{{ $locale }}[{{ $field }}]" value="{{ $value }}">
<span class="linked-picker">
@foreach($list->where('status','published')->whereIn('kind',['projects','research','areas','achievements']) as $linked)
<span><input type="checkbox" value="{{ $linked['key'] }}" aria-label="{{ $linked['title'] }}" @checked(in_array($linked['key'],array_map('trim',explode(',',$value))))> {{ $linked['title'] }}</span>
@endforeach</span>
@elseif($field==='type' && $kind==='achievements')
<input name="{{ $locale }}[type]" list="achievement-{{ $locale }}" value="{{ $value?:($edit->isEmpty()&&in_array(request('type'),['Certificate','Membership','Conference','Award'],true)?($locale==='ar'?config('personal-options.'.request('type')):request('type')):'') }}">
<datalist id="achievement-{{ $locale }}">
@foreach(['Certificate','Membership','Conference','Technical','Award','Competition','Patent','Recommendation','Volunteer','Scientific participation'] as $type)
<option value="{{ $locale==='ar'?config('personal-options.'.$type):$type }}"></option>
@endforeach
</datalist>
@elseif(in_array($field,['parent','target']))
<select name="{{ $locale }}[{{ $field }}]"><option value="">—</option>
@foreach($list->whereIn('kind',$field==='parent'?['nodes']:['projects','research','memberships'])->except($current['key']??'') as $choice)
@php($id=$field==='parent'?$choice['slug']:$choice['key'])
<option value="{{ $id }}" @selected($value===$id)>{{ $choice['title'] }}</option>
@endforeach
</select>
@elseif($field==='platforms')
<input type="hidden" name="{{ $locale }}[platforms]" value="{{ $value }}">
<span class="linked-picker">
@foreach($list->where('kind','categories') as $platform)
<span><input type="checkbox" value="{{ $platform['slug'] }}" @checked(in_array($platform['slug'],explode(',',$value)))> {{ $platform['title'] }}</span>
@endforeach</span>
@elseif($field==='credential')
<select name="{{ $locale }}[credential]"><option value="">—</option>
@foreach($list->where('kind','credentials') as $cat)<option value="{{ $cat['slug'] }}" @selected($value===$cat['slug'])>{{ $cat['title'] }}</option>@endforeach
</select>
@elseif($field==='publish_at')
<input type="datetime-local" name="{{ $locale }}[publish_at]" value="{{ $value }}" dir="ltr"> UTC
@elseif(in_array($field,['topic','source','secondary']))
<select name="{{ $locale }}[{{ $field }}]"><option value="">—</option>
@foreach($list->where('kind',$field==='secondary'?'areas':$field.'s')->where('status','published') as $option)
<option value="{{ $option['slug'] }}" @selected($value===$option['slug'])>{{ $option['title'] }}</option>
@endforeach</select>
@elseif($field==='category')
<select name="{{ $locale }}[category]"><option value="">—</option>
@foreach($list->where('kind',$kind==='research'?'areas':'categories') as $area)
<option value="{{ $area['slug'] }}" @selected($value===$area['slug'])>{{ $area['title'] }}</option>
@endforeach
@if($value && !$list->where('kind',$kind==='research'?'areas':'categories')->firstWhere('slug',$value))<option selected>{{ $value }}</option>@endif</select>
@elseif(in_array($field,['summary','body','abstract','methodology','findings','objectives','conclusions','references','limitations','citation','problem','features','history','roadmap','recommendations']))
<textarea data-prose name="{{ $locale }}[{{ $field }}]">{{ $value }}</textarea>
@elseif($field==='gallery')
<input type="hidden" data-order name="{{ $locale }}[gallery]" value="{{ $value }}">
<span class="gallery-picker">
@php($order=array_flip(explode(',',$value)))
@foreach($media->where('is_published',1)->filter(fn($f)=>str_starts_with(json_decode($f->body)->mime,'image/'))->sortBy(fn($f)=>$order[substr($f->key,6)]??PHP_INT_MAX) as $pic)
<button type="button" draggable="true" aria-pressed="{{ isset($order[substr($pic->key,6)])?'true':'false' }}" data-photo="{{ substr($pic->key,6) }}"><img draggable="false" loading="lazy" width="64" height="64" src="/media/{{ substr($pic->key,6) }}?thumb" alt="{{ $pic->title }}"></button>
@endforeach</span>
@elseif(in_array($field,config('portfolio.files'))||$field==='reactor'||config('portfolio.options.'.$field))
<select name="{{ $locale }}[{{ $field }}]"><option value="">—</option>
@if($field==='reactor')<option value="photo" @selected($value==='photo')>260877 · {{ $t('Adaptation','نسخة مشتقة') }}</option>@endif
@if(config('portfolio.options.'.$field))
@foreach(config('portfolio.options.'.$field) as $option)<option value="{{ $option }}" @selected($value===$option)>{{ $locale==='ar'?config('personal-options.'.$option,$option):$option }}</option>@endforeach
@else
@foreach($media->where('is_published',1) as $file)<option value="{{ substr($file->key,6) }}" @selected($value===substr($file->key,6))>{{ $file->title }}</option>@endforeach
@endif</select>
@else
<input name="{{ $locale }}[{{ $field }}]" value="{{ $value }}" type="{{ in_array($field,['date','expiry','start','reviewed'])?'date':(in_array($field,config('portfolio.urls'))?'url':'text') }}">
@endif</label>
@endforeach
</div>
@endforeach
</div>
<button class="gold">{{ $t('Save changes','حفظ التغييرات') }}</button>
<select name="size" aria-label="{{ $t('Viewport','عرض المعاينة') }}"><option value="desktop">{{ $t('Desktop','حاسوب') }}</option><option value="tablet">{{ $t('Tablet','جهاز لوحي') }}</option><option value="mobile">{{ $t('Mobile','هاتف') }}</option></select>
<select name="theme" aria-label="{{ $t('Theme','المظهر') }}"><option value="dark">{{ $t('Dark','داكن') }}</option><option value="light">{{ $t('Light','فاتح') }}</option></select>
@foreach(['en','ar'] as $l)<button formaction="{{ $prefix }}/preview" formtarget="_blank" name="preview" value="{{ $l }}">{{ $t('Preview','معاينة') }} {{ strtoupper($l) }}</button>@endforeach
</form>
</div>
</div>
<details id="files"><summary>{{ $t('Media library','مكتبة الوسائط') }}</summary>
<form action="{{ $prefix }}/upload" method="post" enctype="multipart/form-data" class="grid">@csrf
<label>{{ $t('Files','الملفات') }}<input type="file" name="assets[]" required multiple accept="image/jpeg,image/webp,image/png,application/pdf,video/mp4"></label>
<label>{{ $t('Folder','المجلد') }}<input name="folder"></label><label>{{ $t('English alternative text','النص البديل الإنجليزي') }}<input name="alt_en"></label><label>النص البديل<input name="alt_ar"></label>
<label><input name="public" type="checkbox" value="1"> {{ $t('Allow public access by URL','السماح بالوصول العام بالرابط') }}</label>
<button>{{ $t('Upload','رفع') }}</button></form>
<input id="file-filter" aria-label="{{ $t('Media','الوسائط') }}" placeholder="{{ $t('Search media','ابحث في الوسائط') }}">
@foreach($media as $file)
@php($info=json_decode($file->body,true))
<div class="media-row">
@if($info['mime']==='video/mp4')<video controls preload="none" src="/media/{{ substr($file->key,6) }}" aria-label="{{ $file->title }}"></video>@endif
@if(str_starts_with($info['mime'],'image/'))<img loading="lazy" width="70" height="70" src="/media/{{ substr($file->key,6) }}?thumb" alt="{{ $info['alt_'.$lang]??'' }}">@endif
<a href="/media/{{ substr($file->key,6) }}">{{ $file->title }}</a> · {{ $file->is_published?$t('Public','عام'):$t('Private','خاص') }} · {{ $info['folder']??'' }}
@foreach($groups as $key=>$variants)
@if($variants->contains(fn($row)=>str_contains(json_encode($row),substr($file->key,6))))<a href="{{ $prefix }}?edit={{ $key }}#edit">{{ $key }}</a>@endif
@endforeach
@include('personal.media-actions')
</div>@endforeach
</details>
<details id="messages"><summary>{{ $t('Messages','الرسائل') }}</summary>
@foreach($messages as $message)<h3>{{ $message->name }} · {{ $message->email }}</h3><p>{{ $message->company }} · {{ $message->country }} · {{ $t($message->reason,config('portfolio.reasons.'.$message->reason,$message->reason)) }}</p><p class="prose">{{ $message->message }}</p>
@if(config('mail.default')==='smtp')<form method="post" action="{{ $prefix }}/reply/{{ $message->id }}">@csrf<textarea name="reply" required></textarea><button>{{ $t('Reply','رد') }}</button></form>@endif
@endforeach
@if($messages->previousPageUrl())<a href="{{ $messages->previousPageUrl() }}#messages">←</a>@endif
@if($messages->nextPageUrl())<a href="{{ $messages->nextPageUrl() }}#messages">→</a>@endif
</details>
<details id="versions"><summary>{{ $t('Revision history','سجل الإصدارات') }}</summary>
@foreach($history as $version)<form method="post" action="{{ $prefix }}/restore/{{ $version->id }}">@csrf{{ $version->title }} · {{ $version->created_at }} <button>{{ $t('Restore as draft','استعادة كمسودة') }}</button></form>@endforeach
</details>
@include('personal.insights')
@include('personal.security')
<details id="security"><summary>{{ $t('Security & audit','الأمان والتدقيق') }}</summary>
<form method="post" action="{{ $prefix }}/users/password">@csrf @method('PUT')
@foreach(['current_password'=>'كلمة المرور الحالية','password'=>'كلمة المرور الجديدة','password_confirmation'=>'تأكيد كلمة المرور'] as $field=>$label)<label>{{ $t(str_replace('_',' ',$field),$label) }}<input type="password" name="{{ $field }}" required></label>@endforeach<button>{{ $t('Change password','تغيير كلمة المرور') }}</button></form>
@foreach($events as $event)<p>{{ $event->created_at }} · {{ $event->method }} · {{ $event->route }}</p>@endforeach
</details>
</article>
