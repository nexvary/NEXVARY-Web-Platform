@extends('white-label.owner-layout', ['module' => 'updates'])
@section('owner-content')
@php
    $ar = $locale === 'ar';
    $t = fn(string $en, string $arabic) => $ar ? $arabic : $en;
    $lic = $status['license'] ?? [];
    $entitled = $status['updates_entitled'] ?? false;
    $licActive = ($lic['status'] ?? '') === 'active';
    $configured = $status['configured'] ?? false;
    $canInstall = $status['can_install'] ?? false;
    $canRollback = $status['can_rollback'] ?? false;
    $version = $status['current_version'] ?? '—';
    $prefix = $status['admin_prefix'] ?? '';
@endphp

<div class="owner-content">

{{-- License status summary --}}
<div class="panel">
    <h2><img src="/assets/admin/icons/verified.svg" class="card-icon" alt="">{{ $t('License', 'الترخيص') }}</h2>
    @if($licActive)
        <p><strong style="color:#8de9bd">{{ $t('Active', 'نشط') }}</strong> — {{ $lic['edition'] ?? '' }} &nbsp;·&nbsp; <span dir="ltr">{{ $lic['domain'] ?? '' }}</span></p>
        <p class="mt-2 text-sm" style="color:{{ $entitled ? '#8de9bd' : '#f87171' }}">
            {{ $entitled
                ? $t('Updates entitled until '.$lic['updates_until'], 'التحديثات مؤهّلة حتى '.$lic['updates_until'])
                : $t('Update entitlement expired '.$lic['updates_until'], 'انتهت صلاحية التحديث '.$lic['updates_until']) }}
        </p>
    @else
        <p style="color:#f87171">{{ $t('No active license installed.', 'لا يوجد ترخيص نشط مثبّت.') }}</p>
        <a href="{{ route('admin.white-label.license', ['lang' => $locale]) }}" class="button" style="margin-top:14px">{{ $t('License details', 'تفاصيل الترخيص') }}</a>
    @endif
</div>

{{-- Current version --}}
<div class="panel">
    <h2><img src="/assets/admin/icons/deployments.svg" class="card-icon" alt="">{{ $t('Installed version', 'الإصدار المثبّت') }}</h2>
    <p dir="ltr" style="font-size:1.5rem;font-weight:800;margin-top:8px">{{ $version }}</p>
    <p style="font-size:12px;color:#8899aa;margin-top:6px">NEXVARY SiteOS</p>
</div>

{{-- Update protection info --}}
<div class="panel wide">
    <h2><img src="/assets/admin/icons/security.svg" class="card-icon" alt="">{{ $t('Update protection', 'حماية التحديث') }}</h2>
    <p>{{ $t('Every update is verified with an Ed25519 publisher signature and SHA-256 checksum before installation. A protected backup is created and a health check runs after each update. A failed health check automatically restores the previous release. Your branding, content and owner accounts are always preserved.', 'كل تحديث يُتحقق منه بتوقيع Ed25519 من الناشر ومجموع تحقق SHA-256 قبل التثبيت. يُنشأ نسخ احتياطي محمي وتُجرى فحوصات صحية بعد كل تحديث. إذا فشل الفحص يُستعاد الإصدار السابق تلقائيًا. تُحفظ علامتك التجارية ومحتواك وحسابات المالك دائمًا.') }}</p>
</div>

{{-- Check/install/rollback actions --}}
<div class="panel wide">
    <h2><img src="/assets/admin/icons/updates.svg" class="card-icon" alt="">{{ $t('Software updates', 'تحديثات البرنامج') }}</h2>

    @if(!$entitled)
        <div role="alert" class="notice" style="border-color:#a75c66;background:#30151e;color:#ffd1d6">
            {{ $t('Update entitlement has expired. Renew your SiteOS license at nexvary.com to receive updates.', 'انتهت صلاحية التحديث. جدّد ترخيص SiteOS على nexvary.com للحصول على التحديثات.') }}
        </div>
    @elseif(!$configured)
        <div role="alert" class="notice" style="border-color:#a75c66;background:#30151e;color:#ffd1d6">
            {{ $t('SiteOS update channel is not configured. Set WHITE_LABEL_SITEOS_MANIFEST_URL in your environment file.', 'قناة تحديثات SiteOS غير مهيّأة. أضف WHITE_LABEL_SITEOS_MANIFEST_URL إلى ملف البيئة.') }}
        </div>
    @else
        <form method="POST" action="{{ route('admin.white-label.updates.check', ['lang' => $locale]) }}" style="display:inline">
            @csrf
            <button type="submit" class="button">
                <img src="/assets/admin/icons/updates.svg" width="22" height="22" alt="">
                {{ $t('Check for updates', 'البحث عن تحديث') }}
            </button>
        </form>
        @if($canRollback)
        <form method="POST" action="{{ route('admin.white-label.updates.rollback', ['lang' => $locale]) }}" style="display:inline;margin-inline-start:12px" onsubmit="return confirm('{{ $t('This will restore the previous release. Continue?', 'سيتم استعادة الإصدار السابق. هل تريد المتابعة؟') }}')">
            @csrf
            <button type="submit" class="button">{{ $t('Restore previous release', 'استعادة الإصدار السابق') }}</button>
        </form>
        @endif
    @endif

    @if(!$canInstall && $entitled)
        <p class="help-note" style="margin-top:12px">{{ $t('One-time setup: PHP CLI must be enabled on this hosting account before update installation is possible.', 'إعداد لمرة واحدة: يجب تفعيل PHP CLI على حساب الاستضافة قبل تثبيت التحديثات.') }}</p>
    @endif

    @if($error ?? null)
        <div role="alert" style="margin-top:16px;padding:14px;border:1px solid #a75c66;border-radius:12px;background:#30151e;color:#ffd1d6">
            <p>{{ $t('The operation did not complete.', 'لم تكتمل العملية.') }}</p>
            <p style="font-size:12px;margin-top:6px" dir="ltr">{{ $error }}</p>
        </div>
    @endif

    @if($result ?? null)
        <p role="status" style="margin-top:16px;padding:14px;border-radius:12px;background:#0d2a1f;color:#8de9bd">
            {{ ($result['rolled_back'] ?? false)
                ? $t('Restored previous release:', 'تم استعادة الإصدار السابق:')
                : $t('Update installed successfully:', 'تم تثبيت التحديث بنجاح:') }}
            <strong dir="ltr">{{ $result['installed_version'] ?? '' }}</strong>
        </p>
    @endif

    @if($checked ?? null)
        <div style="margin-top:18px;padding:18px;border:1px solid #384a60;border-radius:14px;background:#0b1623">
            <h3>
                {{ ($checked['update_available'] ?? false)
                    ? $t('Update available', 'يتوفر تحديث')
                    : $t('You are up to date', 'أنت على أحدث إصدار') }}
                <span dir="ltr" style="font-weight:400;font-size:14px"> {{ $checked['available_version'] ?? '' }}</span>
            </h3>
            @if($checked['notes'] ?? null)
                <p style="margin-top:8px;white-space:pre-wrap;font-size:13px;color:#b0c4d8">{{ $checked['notes'] }}</p>
            @endif
            @if($checked['update_available'] ?? false)
                @if($canInstall)
                    <form method="POST" action="{{ route('admin.white-label.updates.install', ['lang' => $locale]) }}" style="margin-top:14px" onsubmit="return confirm('{{ $t('The site will briefly enter maintenance. Continue?', 'سيدخل الموقع في وضع الصيانة مؤقتًا. هل تريد المتابعة؟') }}')">
                        @csrf
                        <input type="hidden" name="version" value="{{ $checked['available_version'] ?? '' }}">
                        <input type="hidden" name="sha256" value="{{ $checked['sha256'] ?? '' }}">
                        <input type="hidden" name="descriptor" value="{{ $checked['descriptor'] ?? '' }}">
                        <input type="hidden" name="signature" value="{{ $checked['signature'] ?? '' }}">
                        <button type="submit" class="button">
                            <img src="/assets/admin/icons/deployments.svg" width="22" height="22" alt="">
                            {{ $t('Install update', 'تثبيت التحديث') }}
                        </button>
                    </form>
                @else
                    <p class="help-note" style="margin-top:12px">{{ $t('PHP CLI must be enabled on this hosting account to install updates.', 'يجب تفعيل PHP CLI على حساب الاستضافة لتثبيت التحديثات.') }}</p>
                @endif
            @endif
        </div>
    @endif
</div>

{{-- Update history if available --}}
<div class="panel wide">
    <h2><img src="/assets/admin/icons/audit.svg" class="card-icon" alt="">{{ $t('Installation notes', 'ملاحظات التثبيت') }}</h2>
    <p style="font-size:12px;color:#8899aa">{{ $t('Updates install published, tested releases. They do not diagnose new problems automatically. Installation and rollback require owner access. Contact nexvary.com for support.', 'تقوم التحديثات بتثبيت إصدارات منشورة ومختبرة. لا تشخّص أخطاءً جديدة تلقائيًا. يتطلب التثبيت والاستعادة وصول المالك. تواصل مع nexvary.com للدعم.') }}</p>
</div>

</div>
@endsection
