@php
$updatesRoot=dirname(base_path());
$releaseList=App\Support\PersonalRelease::catalog($updatesRoot,$releaseErrors);
$pending=Illuminate\Support\Facades\Storage::disk('local')->json('update-request.json');
$history=App\Support\PersonalChannel::history($updatesRoot);
$offer=session('personalOffer');
@endphp
<h3>{{ $t('Installed version','الإصدار المثبت') }} · {{ App\Support\PersonalRelease::VERSION }}</h3>
<p>{{ $t('Only releases signed by your pinned key are eligible. A trusted operator applies requests offline after backup.','تُقبل الإصدارات الموقعة بالمفتاح المثبّت فقط. ينفذ مسؤول الخادم الطلب في وضع الصيانة بعد النسخ الاحتياطي.') }}</p>
<form method="post" action="{{ $prefix }}/security#updates">@csrf
<label>{{ $t('Current password','كلمة المرور الحالية') }}<input type="password" name="current_password" required autocomplete="current-password"></label>
<button name="action" value="check-release">{{ $t('Check for updates','التحقق من التحديثات') }}</button>
</form>
@if(session('channelStatus')==='current')
<p role="status">{{ $t('No newer signed release found.','لم يُعثر على إصدار موقّع أحدث.') }}</p>
@elseif(session('channelStatus')==='failed')
<p role="alert">{{ $errors->first('version') }}</p>
@elseif($offer)
<p role="status"><bdi>{{ $offer['version'] }}</bdi> · {{ number_format($offer['bytes']/1048576,1) }} MiB · {{ $t('Manifest signature verified','تم التحقق من توقيع بيان الإصدار') }}</p>
<p>{{ $offer['notes'] ?: $t('No signed release notes supplied.','لم تُرفق ملاحظات موقّعة لهذا الإصدار.') }}</p>
@if(session('channelStatus')==='available')
<form method="post" action="{{ $prefix }}/security#updates">@csrf
<input type="hidden" name="digest" value="{{ $offer['digest'] }}">
<label>{{ $t('Current password','كلمة المرور الحالية') }}<input type="password" name="current_password" required autocomplete="current-password"></label>
<button name="action" value="stage-release">{{ $t('Download and verify','تنزيل الحزمة والتحقق منها') }}</button>
</form>
@else
<p>{{ $t('Verified package staged. Installation requires separate approval.','جُهّزت الحزمة بعد التحقق منها. يتطلب التثبيت موافقة منفصلة.') }}</p>
@endif
@endif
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
@if(isset($event['event'],$event['target'],$event['time']) && is_string($event['event']) && is_string($event['time']))
<p>{{ $event['time'] }} · {{ $t($event['event'],['retention'=>'تنظيف النسخ','installed'=>'تم التثبيت','backup'=>'نسخة احتياطية','restored'=>'تمت الاستعادة','failed'=>'فشل','rehearsed'=>'تم اختبار التراجع'][$event['event']]??'—') }} · {{ is_string($event['target'])?$event['target']:number_format((int) data_get($event,'target.bytes',0)).' B' }}</p>
@endif
@empty<p>{{ $t('No updates recorded.','لا توجد تحديثات مسجلة.') }}</p>@endforelse
