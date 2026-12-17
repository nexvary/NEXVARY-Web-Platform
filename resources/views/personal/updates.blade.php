@php
$updatesRoot=dirname(base_path());
$releaseList=App\Support\PersonalRelease::catalog($updatesRoot,$releaseErrors);
$pending=Illuminate\Support\Facades\Storage::disk('local')->json('update-request.json');
$history=array_reverse(array_slice(@file($updatesRoot.'/me-history.jsonl',FILE_IGNORE_NEW_LINES)?:[],-20));
@endphp
<h3>{{ $t('Installed version','الإصدار المثبت') }} · {{ App\Support\PersonalRelease::VERSION }}</h3>
<p>{{ $t('Only releases signed by your pinned key are eligible. A trusted operator applies requests offline after backup.','تُقبل الإصدارات الموقعة بالمفتاح المثبّت فقط. ينفذ مسؤول الخادم الطلب في وضع الصيانة بعد النسخ الاحتياطي.') }}</p>
@if($pending)<p role="status">{{ $t('Pending request','طلب قيد الانتظار') }} · {{ $pending['version']??'' }}</p>@endif
@forelse($releaseList as $version=>$release)
<p>{{ $version }} · {{ $release?$t('Signature and checksum verified','تم التحقق من التوقيع والبصمة'):App\Support\PersonalRelease::reason($releaseErrors[$version]??'', $ar) }}</p>
@if($release)
<code>{{ $release['sha256'] }}</code>
<form method="post" action="{{ $prefix }}/security#updates">@csrf
<input type="hidden" name="version" value="{{ $version }}">
<label>{{ $t('Current password','كلمة المرور الحالية') }}<input type="password" name="current_password" required autocomplete="current-password"></label>
<button name="action" value="update">{{ $t('Request offline update','طلب تحديث في وضع الصيانة') }}</button></form>
@endif
@empty<p>{{ $t('No staged releases.','لا توجد إصدارات مجهزة للتثبيت.') }}</p>@endforelse
<h3>{{ $t('Update history','سجل التحديثات') }}</h3>
@forelse($history as $line)
@php($event=json_decode($line,true))
@if(isset($event['event'],$event['target'],$event['time']))
<p>{{ $event['time'] }} · {{ $t($event['event'],['installed'=>'تم التثبيت','backup'=>'نسخة احتياطية','restored'=>'تمت الاستعادة','failed'=>'فشل','rehearsed'=>'تم اختبار التراجع'][$event['event']]??'—') }} · {{ $event['target'] }}</p>
@endif
@empty<p>{{ $t('No updates recorded.','لا توجد تحديثات مسجلة.') }}</p>@endforelse
