@php
$ar = request('lang',app()->getLocale())==='ar';
$t = fn($en,$arabic) => $ar ? $arabic : $en;
$can = fn($key) => in_array($key,config('backup.abilities'),true);
$size = fn($n) => $n===null?'—':($n<1048576?number_format($n/1024,1).' KiB':number_format($n/1048576,1).' MiB');
$me = config('nexvary.personal');
$verified = array_filter($rows,fn($row)=>$row['status']==='VERIFIED' && $row['eligible']);
$last = reset($verified);
$limits = $health['limits']??[];
$heartbeat = $state['heartbeat']??null;
$stale = !$heartbeat || time()-$heartbeat>900;
$events = array_reverse($state['events']??[]);
$restored = collect($events)->first(fn($event)=>$event['status']==='Completed' && $event['action']==='restore');
$theme = request('theme')==='light'?'light':'dark';
$action = fn($name)=>route('backup.operate',$name);
$preview = session('preview');
$job = $state['job']??null;
$labels = ['Scheduled'=>'مجدولة','Cancelled'=>'ملغاة','Pending'=>'بانتظار التنفيذ','Running'=>'قيد التشغيل','Verifying'=>'جارٍ التحقق','Completed'=>'اكتملت','Failed'=>'فشلت','Interrupted'=>'انقطاع','Recovering'=>'استئناف','Quarantined'=>'معزولة','create'=>'نسخ','restore'=>'استرجاع مرحلي','verify'=>'تحقق','pin'=>'تثبيت','unpin'=>'إلغاء التثبيت','cleanup'=>'تنظيف','preview'=>'معاينة','settings'=>'الإعدادات','download'=>'تنزيل','VERIFIED'=>'سليمة','PENDING'=>'معلقة','QUARANTINED'=>'معزولة','EXPIRING'=>'انتهاء الصلاحية','insufficient-recovery-points'=>'أقل من نسختين سليمتين','scheduler-stale'=>'تأخر الجدولة','unexpected-growth'=>'نمو غير معتاد','protected'=>'محمية','temporary'=>'مؤقتة','protected-unverified'=>'محمية بانتظار التحقق','unknown'=>'غير معروفة','incomplete'=>'ناقصة'];
$label=fn($key)=>$ar?($labels[$key]??$key):ucfirst(strtolower(str_replace('-',' ',$key)));
@endphp
<!doctype html><html lang="{{ $ar?'ar':'en' }}" dir="{{ $ar?'rtl':'ltr' }}" data-theme="{{ $theme }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>NEXVARY · {{ $t('Backup & Storage Health','النسخ الاحتياطية وصحة التخزين') }}</title>
<style nonce="{{ Vite::cspNonce() }}">
*{box-sizing:border-box}html{--bg:#091322;--card:#101f32;--line:#273a51;--text:#f0f6ff;--sub:#aec2da;--accent:{{ $me?'#f0c991':'#65e3d9' }};--ink:#081b27;color-scheme:dark}
html[data-theme=light]{--bg:#f2f5f9;--card:white;--line:#d8e0eb;--text:#142339;--sub:#495e75;--accent:{{ $me?'#834b0c':'#006b65' }};--ink:white;color-scheme:light}
body{margin:0;background:var(--bg);color:var(--text);font:15px/1.65 system-ui,sans-serif}main{max-width:1160px;margin:auto;padding:0 24px 64px}header,.row,.actions,nav{display:flex;align-items:center;flex-wrap:wrap;gap:12px}header,.row{justify-content:space-between}header{min-height:76px;border-bottom:1px solid var(--line);padding:12px 0}.brand{font-weight:850;letter-spacing:3px}a{color:var(--accent);text-decoration:none}a:hover{text-decoration:underline}nav a{padding:8px 5px}.intro{margin:32px 0 24px}h1{font-size:clamp(25px,3.3vw,39px);letter-spacing:-.025em;margin:4px 0}h2{font-size:19px;margin:0 0 9px}p{margin:6px 0;color:var(--sub)}small,.hint{font-size:13px;color:var(--sub)}.accent{color:var(--accent);font-weight:700}.cards,.grid{display:grid;gap:14px;margin:16px 0}.cards{grid-template-columns:repeat(4,1fr)}.grid{grid-template-columns:1.2fr 1fr}section,details,.notice{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:22px;min-width:0;overflow-wrap:anywhere}.cards section{padding:18px}.value{font-size:24px;font-weight:750;display:block;margin:9px 0}button,input,.btn{border:1px solid var(--line);background:var(--bg);border-radius:10px;min-height:42px;padding:8px 14px;font:inherit;color:var(--text)}button,.btn{cursor:pointer;font-weight:650;font-size:14px}button:hover,.btn:hover{border-color:var(--accent)}button.primary{background:var(--accent);color:var(--ink);border-color:transparent}input{max-width:90px}input[type=checkbox]{vertical-align:middle;min-height:20px}summary{cursor:pointer;font-size:17px;font-weight:650}details{margin:12px 0}.record{padding:15px 0;border-top:1px solid var(--line)}.record:last-child{padding-bottom:0}code{font-size:12px}form{margin:0}.notice{border-inline-start:4px solid var(--accent);margin:15px 0}meter{width:100%;height:18px;accent-color:var(--accent)}.metric{display:flex;justify-content:space-between;gap:12px;padding:6px 0}.metric b{text-align:end}section .actions,details .actions{margin-top:14px}.pill{border-radius:20px;background:var(--bg);padding:3px 12px;font-size:13px;color:var(--accent)}svg{vertical-align:middle;margin-inline-end:10px}.actions{gap:8px}hr{border:0;border-top:1px solid var(--line);margin:15px 0}
@media(max-width:850px){.cards{grid-template-columns:1fr 1fr}.grid{grid-template-columns:1fr}.value{font-size:20px}}
@media(max-width:520px){main{padding:0 14px 38px}header{gap:3px}.intro{margin:20px 0}.cards,.grid{gap:9px}section,details,.cards section{padding:14px}.value{font-size:18px}nav{gap:10px}body{font-size:14px}.actions{gap:6px}button,.btn{padding:8px 11px}}
</style></head>
<body><main>
<header><div class="brand"><svg width="30" height="30" viewBox="0 0 32 32" fill="none" stroke="var(--accent)" stroke-width="2"><path d="M16 2L29 8v9q-2 9-13 13Q5 26 3 17V8Z"/><path d="M9 12l7-3 7 3-7 3zM9 16l7 3 7-3M9 20l7 3 7-3"/></svg>NEXVARY</div>
<nav><a href="{{ url('/'.config('nexvary.admin_prefix')) }}">{{ $t('Administration','الإدارة') }}</a>
<a href="?lang={{ $ar?'en':'ar' }}&theme={{ $theme }}">{{ $ar?'English':'العربية' }}</a>
<a href="?theme={{ $theme==='dark'?'light':'dark' }}&lang={{ $ar?'ar':'en' }}">{{ $theme==='dark'?$t('Light mode','الوضع الفاتح'):$t('Dark mode','الوضع الداكن') }}</a></nav></header>
<div class="row intro"><div><span class="accent" dir="ltr">{{ $me?'me.nexvary.com':'nexvary.com' }} &nbsp; / &nbsp; Backup Manager</span>
<h1>{{ $t('Backup & Storage Health','النسخ الاحتياطية وصحة التخزين') }}</h1></div>
@if($available && $can('create'))<form method="post" action="{{ $action('queue') }}">@csrf<button class="primary">＋ {{ $t('Schedule a full backup','طلب نسخة كاملة') }}</button></form>@endif</div>
@if(!$available)<div class="notice" role="alert">{{ $t('Private vault unavailable. Check the recovery key, directory permissions and signed registry.','الخزنة الخاصة غير متاحة. راجع مفتاح الاسترجاع وأذونات المجلد وسلامة السجل.') }}</div>
@else
@if($review ?? false)
<div role="alert" class="notice">{{ $t('Recovery storage needs inspection. New work is paused. Review the private journal and close verified recovery stages.','تحتاج مساحة الاسترجاع إلى مراجعة. أوقفنا العمليات الجديدة. راجع السجل الخاص وأغلق مساحات الاسترجاع المتحقق منها.') }}</div>
@endif
@if(session('backupStatus') || $errors->any())<div role="status" class="notice">{{ $errors->any() || session('backupStatus')==='failed'?$t('Operation blocked. Review the log and refresh before retrying.','توقفت العملية. راجع السجل وحدّث الصفحة قبل إعادة المحاولة.'):(in_array(session('backupStatus'),['queue','resume-create','verify','restore'],true)?$t('Queued for the next scheduler tick.','سُجّل الطلب للتنفيذ في دورة الجدولة التالية.'): $t('Operation completed.','اكتملت العملية.')) }}</div>@endif
@if($job && !in_array($job['status'],['Completed','Failed','Cancelled'],true))
<section role="status">
<h2>{{ $label($job['action']) }} · {{ $label($job['status']) }}</h2>
<bdi>{{ $job['at'] }}</bdi> · <code>{{ $job['op'] }}</code>
@if($can('create') && $job['action']==='create' && !in_array($job['status'],['Scheduled','Quarantined'],true))
<div class="actions">
<form method="post" action="{{ $action('resume-create') }}">@csrf<input type="hidden" name="op" value="{{ $job['op'] }}"><button>{{ $t('Schedule start or resume','جدولة بدء النسخ أو استئنافه') }}</button></form>
@if($job['status']==='Pending')
<form method="post" action="{{ $action('cancel') }}">@csrf<input type="hidden" name="op" value="{{ $job['op'] }}"><button>{{ $t('Cancel queued backup','إلغاء طلب النسخ') }}</button></form>
@endif
</div>
@endif
</section>
@endif
<div class="cards">
<section><small>{{ $t('Verified full backups','النسخ الكاملة السليمة') }}</small><span class="value" dir="ltr">{{ count($verified) }} / {{ $state['keep'] }}</span><span class="accent">{{ count($verified)>=2?$t('Protected','محمية'):$t('More copies needed','الحماية غير مكتملة') }}</span></section>
<section><small>{{ $t('Encrypted archives','الأرشيفات المشفرة') }}</small><bdi class="value" dir="ltr">{{ $size(array_sum(array_column($rows,'bytes'))) }}</bdi><small>AES-256 · ZIP</small></section>
<section><small>{{ $t('Last verified backup','آخر نسخة سليمة') }}</small><bdi class="value">{{ $last?substr($last['created'],0,10):'—' }}</bdi><small>{{ $last?substr($last['created'],11,8).' UTC':'—' }}</small></section>
<section><small>{{ $t('Last staged recovery','آخر استرجاع مرحلي') }}</small><bdi class="value">{{ $restored?substr($restored['at'],0,10):'—' }}</bdi><small>{{ $restored?substr($restored['at'],11,8).' UTC':$t('No recent drill','لا توجد تجربة حديثة') }}</small></section>
</div>
<section><div class="row"><h2>{{ $t('Backup history','سجل النسخ الاحتياطية') }}</h2><a href="{{ request()->fullUrl() }}">{{ $t('Refresh','تحديث') }} ↻</a></div>
@forelse($rows as $id=>$r)
<div class="row record"><div><strong dir="ltr">{{ $r['source'] }}</strong> <span class="pill">{{ $label($r['status']) }} {{ $r['protected']?' · '.$t('Pinned','مثبتة'):'' }}</span>
<p><bdi>{{ substr($r['created'],0,10) }}</bdi> · <bdi dir="ltr">{{ $size($r['bytes']) }}</bdi> · {{ number_format($r['files']) }} {{ $t('files','ملف') }}</p><code>{{ $id }}</code></div>
@if($r['status']==='VERIFIED')<div class="actions">
@foreach(['verify'=>$t('Verify','تحقق'),($r['protected']?'unpin':'pin')=>$r['protected']?$t('Unpin','إلغاء التثبيت'):$t('Pin','تثبيت')] as $op=>$title)
@if($can($op==='unpin'?'pin':$op))<form method="post" action="{{ $action($op) }}">@csrf<input type="hidden" name="id" value="{{ $id }}"><button>{{ $title }}</button></form>@endif
@endforeach
@if(isset($downloads[$id]))<a class="btn" href="{{ $downloads[$id] }}">{{ $t('Download','تنزيل') }}</a>@endif
</div>@endif</div>
@empty<p>{{ $t('No full backups have been registered.','لم تُسجّل نسخ كاملة بعد.') }}</p>@endforelse
</section>
<div class="grid">
<section><h2>{{ $t('Storage monitor','مراقبة التخزين') }}</h2>
<p>{{ $t('Private full-backup folder only','مجلد النسخ الكاملة الخاص فقط') }}</p>
<div class="metric">{{ $t('Used space','المساحة المستخدمة') }}<b dir="ltr">{{ $size($health['bytes']??null) }}</b></div>
<div class="metric">{{ $t('Files / directories','الملفات / المجلدات') }}<b dir="ltr">{{ $health['files']??'—' }} / {{ $health['directories']??'—' }}</b></div>
<div class="metric">{{ $t('Temporary storage','التخزين المؤقت') }}<b dir="ltr">{{ $size($health['temporary']??null) }}</b></div>
<hr><strong>{{ $t('Hosting account','حساب الاستضافة') }}</strong>
@foreach([['Inodes','used','account'],[$t('Disk','القرص'),'disk_bytes','disk_limit']] as [$name,$used,$total])
<div class="metric">{{ $name }}<b dir="ltr">{{ $used==='used'?($limits[$used]??'—'):$size($limits[$used]??null) }} / {{ $used==='used'?($limits[$total]??'—'):$size($limits[$total]??null) }}</b></div>
@if(isset($limits[$used],$limits[$total]) && $limits[$total]>0)<meter aria-label="{{ $name }}" max="{{ $limits[$total] }}" value="{{ $limits[$used] }}"></meter>
<small>{{ $t('Available','المتاح') }} · {{ $used==='used'?max(0,$limits[$total]-$limits[$used]):$size(max(0,$limits[$total]-$limits[$used])) }}</small>@endif
@endforeach
<p class="hint">{{ $health['accountSource']??$t('Account usage unknown','استهلاك الحساب غير معلوم') }} · <bdi>{{ $health['time']??'—' }}</bdi></p></section>
<section><h2>{{ $t('Retention policy','سياسة الاحتفاظ') }}</h2>
<p>{{ $t('Keep the latest verified copies. Pinned archives can increase the total. Update deltas use a separate recovery chain.','نحتفظ بأحدث النسخ السليمة. قد يزيد العدد بسبب النسخ المثبتة. لنسخ التحديثات التفاضلية سلسلة مستقلة.') }}</p>
@if($can('settings'))<form method="post" action="{{ $action('settings') }}">@csrf<div class="actions">
<label>{{ $t('Keep','احتفظ') }} <input type="number" name="keep" min="2" max="10" value="{{ $state['keep'] }}"></label>
<label>{{ $t('Historical','تاريخية') }} <input name="history" type="number" min="0" max="3" value="{{ $state['history'] }}"></label></div>
<p><label><input type="checkbox" name="daily" value="1" @checked($state['daily'])> {{ $t('Daily full backup (UTC)','نسخة كاملة يومية (UTC)') }}</label></p>
<p><label>{{ $t('Start hour (UTC, 0–23)','ساعة البدء بالتوقيت العالمي (0–23)') }} <input type="number" min="0" max="23" required name="hour" value="{{ $state['hour'] }}"></label></p>
<p><label>{{ $t('Early disk and inode alert (%)','التنبيه المبكر للمساحة وعدد الملفات (%)') }} <input type="number" min="50" max="70" required name="early" value="{{ $state['early'] }}"></label></p>
<p>{{ (config('backup.alert_email') ?: config('updates.alert_email')) ? $t('Alert recipient configured','وجهة التنبيهات مضبوطة') : $t('No alert recipient configured','وجهة التنبيهات غير مضبوطة') }}</p>
<button>{{ $t('Save settings','حفظ الإعدادات') }}</button></form>@endif
<hr><h2>{{ $t('Scheduler','الجدولة') }}</h2>
<span class="accent">{{ $stale?$t('Heartbeat overdue','تأخرت إشارة الجدولة'):$t('Recent heartbeat','وصلت إشارة حديثة') }}</span>
<p dir="ltr">{{ $heartbeat?gmdate('Y-m-d H:i:s',$heartbeat).' UTC':'—' }}</p>
</section></div>
<section><h2>{{ $t('Automatic cleanup','التنظيف التلقائي') }}</h2>
<p>{{ $t('After a verified backup and daily at 04:17 application time. Legacy data is excluded.','بعد التحقق من النسخ ويوميًا عند 04:17 بتوقيت التطبيق. تُستبعد البيانات القديمة.') }}</p>
@if($can('cleanup'))<form method="post" action="{{ $action('preview') }}">@csrf<button>{{ $t('Preview cleanup','معاينة التنظيف') }}</button></form>
@if($preview)<p>{{ $t('Reclaimable','قابل للاسترداد') }} · {{ $size($preview['bytes']) }} · {{ $preview['inodes'] }} inodes</p>
@foreach($preview['ids'] as $id)<p><code>{{ $id }}.zip</code> · {{ $t('Outside retention','خارج حد الاحتفاظ') }}</p>@endforeach
@if($preview['ids'])<form method="post" action="{{ $action('cleanup') }}">@csrf<input type="hidden" name="digest" value="{{ $preview['digest'] }}"><label><input type="checkbox" name="confirmed" value="1" required> {{ $t('Delete the listed files','حذف الملفات المعروضة') }}</label><button>{{ $t('Confirm cleanup','تأكيد التنظيف') }}</button></form>@endif
@endif @endif</section>
<details><summary>{{ $t('Restore center','مركز الاسترجاع') }}</summary>
<p>{{ $t('Extract to a private staging directory. This does not replace live data. SQL dumps require an isolated import.','استخراج إلى مجلد مرحلي خاص دون استبدال البيانات الحية. تحتاج ملفات SQL إلى استيراد معزول.') }}</p>
@if($can('restore'))@foreach($verified as $id=>$row)<form class="actions" method="post" action="{{ $action('restore') }}">@csrf<input type="hidden" name="id" value="{{ $id }}"><label><input type="checkbox" required name="confirmed" value="1"> <code>{{ $id }}</code></label><button>{{ $t('Stage recovery','استخراج مرحلي') }}</button></form>@endforeach @endif</details>
<details><summary>{{ $t('Legacy backups · read only','النسخ القديمة · للقراءة فقط') }}</summary>
@forelse($health['legacy']??[] as $name=>$kind)<p><bdi>{{ $name }}</bdi> · {{ $label($kind) }}</p>@empty<p>—</p>@endforelse</details>
<details><summary>{{ $t('Notifications and diagnostics','الإشعارات والتشخيص') }}</summary><p>PHP {{ PHP_VERSION }} · ZIP {{ extension_loaded('zip')?'✓':'—' }} · {{ implode(' / ',config('backup.thresholds')) }} %</p>
@foreach($health['alerts']??[] as $event)<p>{{ $label($event) }}</p>@endforeach</details>
<details><summary>{{ $t('Operation log','سجل العمليات') }}</summary>
@foreach($events as $event)<div class="record"><bdi>{{ $event['at'] }}</bdi> · {{ $label($event['action']) }} · {{ $label($event['status']) }} · {{ $event['actor']?:'CLI' }} · <code>{{ $event['op'] }}</code></div>@endforeach</details>
@endif</main></body></html>
