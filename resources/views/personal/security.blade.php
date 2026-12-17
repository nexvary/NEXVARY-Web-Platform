@php($owner=request()->user())
<details id="access" @if(session('setup')||session('show_codes')||$errors->any()) open @endif>
<summary>{{ $t('Authentication and sessions','المصادقة والجلسات') }}</summary>
@if(session('setup') && $owner->two_factor_secret && !$owner->hasEnabledTwoFactorAuthentication())
<p>{{ $t('Scan this code in your authenticator, then enter the six-digit code.','امسح الرمز بتطبيق المصادقة، ثم أدخل الأرقام الستة.') }}</p>
<div>{!! $owner->twoFactorQrCodeSvg() !!}</div>
@endif
@if(session('show_codes'))
<p>{{ $t('Save these recovery codes offline.','احفظ رموز الاسترداد في مكان آمن دون اتصال.') }}</p>
@foreach($owner->recoveryCodes() as $code)<p dir="ltr"><code>{{ $code }}</code></p>@endforeach
@endif
<form method="post" action="{{ $prefix }}/security#access">@csrf
<label>{{ $t('Current password','كلمة المرور الحالية') }}<input type="password" name="current_password" autocomplete="current-password" required></label>
@if($owner->hasEnabledTwoFactorAuthentication())
<button name="action" value="rotate">{{ $t('Replace recovery codes','استبدال رموز الاسترداد') }}</button>
<button name="action" value="disable">{{ $t('Disable two-factor authentication','إلغاء المصادقة الثنائية') }}</button>
@else
<button name="action" value="enable">{{ $t('Set up authenticator','إعداد تطبيق المصادقة') }}</button>
@if($owner->two_factor_secret)<label>{{ $t('Authenticator code','رمز المصادقة') }}<input name="code" inputmode="numeric" maxlength="6"></label><button name="action" value="confirm">{{ $t('Confirm code','تأكيد الرمز') }}</button>@endif
@endif
<button name="action" value="unlock">{{ $t('Unlock passkey settings','فتح إعدادات مفاتيح المرور') }}</button>
@if(config('session.driver')==='database')<button name="action" value="sessions">{{ $t('End other sessions','إنهاء الجلسات الأخرى') }}</button>@endif
</form>
@if(time()-session('auth.password_confirmed_at',0)<300)
<form id="register-key" data-endpoint="{{ route('passkey.store',absolute:false) }}">@csrf
<label>{{ $t('Passkey name','اسم مفتاح المرور') }}<input required name="name" maxlength="60"></label>
<button>{{ $t('Register passkey','إضافة مفتاح مرور') }}</button><output></output></form>
@foreach($owner->passkeys as $key)
<form method="post" action="{{ route('passkey.destroy',$key) }}">@csrf @method('DELETE'){{ $key->name }} <button>{{ $t('Remove key','حذف المفتاح') }}</button></form>
@endforeach
@vite('resources/js/personal-security.ts')
@endif
</details>
<details id="accounts"><summary>{{ $t('Users & permissions','المستخدمون والصلاحيات') }}</summary>
<p>{{ $t('Contributors submit drafts only. Confirm their identity before granting access.','يقتصر دور المساهم على تقديم المسودات. تحقّق من هويته قبل منح الوصول.') }}</p>
@foreach(App\Models\User::whereIn('role',['contributor','disabled'])->get() as $person)
<form method="post" action="{{ $prefix }}/accounts#accounts" class="filters">@csrf
{{ $person->email }}<input type="hidden" name="id" value="{{ $person->id }}">
<label>{{ $t('Owner password','كلمة مرور المالك') }}<input required type="password" name="current_password"></label>
<button name="role" value="{{ $person->is_admin?'disabled':'contributor' }}">{{ $person->is_admin?$t('Disable','تعطيل'):$t('Reactivate','إعادة تفعيل') }}</button></form>
@endforeach
<form method="post" class="grid" action="{{ $prefix }}/accounts#accounts">@csrf
@foreach(['name'=>'الاسم','email'=>'البريد','password'=>'كلمة مرور المساهم','password_confirmation'=>'تأكيد كلمة المرور','current_password'=>'كلمة مرور المالك'] as $f=>$label)
<label>{{ $t(ucfirst(str_replace('_',' ',$f)),$label) }}<input required name="{{ $f }}" type="{{ str_contains($f,'password')?'password':($f==='email'?'email':'text') }}"></label>
@endforeach
<button name="role" value="contributor">{{ $t('Create contributor','إضافة مساهم') }}</button></form></details>
<details id="archives"><summary>{{ $t('Encrypted editorial backups','نسخ المحتوى المشفّرة') }}</summary>
<form method="post" action="{{ $prefix }}/security">@csrf
<label>{{ $t('Owner password','كلمة مرور المالك') }}<input required type="password" name="current_password"></label>
<button name="action" value="backup">{{ $t('Download encrypted snapshot','تنزيل نسخة مشفّرة') }}</button></form>
<p>{{ $t('Restore on a clean installation using the same private app key. Authentication and audit records require a full database backup.','استعد النسخة على تثبيت فارغ بمفتاح التطبيق نفسه. حسابات الدخول وسجلات التدقيق تتطلب نسخة كاملة من قاعدة البيانات.') }}</p>
<code dir="ltr">php artisan personal:restore archives/&lt;name&gt;.enc</code></details>
