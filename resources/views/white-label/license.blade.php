@extends('white-label.owner-layout', ['module' => 'license'])
@section('owner-content')
@php
    $ar = $locale === 'ar';
    $t = fn(string $en, string $arabic) => $ar ? $arabic : $en;
    $issued = $status['commercial_license_issued'] ?? false;
    $active = ($status['status'] ?? '') === 'active';
    $edition = $status['edition'] ?? null;
    $editionLabel = match ($edition) {
        'business'     => $t('Business', 'الأعمال'),
        'professional' => $t('Professional', 'الاحترافية'),
        'starter'      => $t('Starter', 'الأساسية'),
        default        => $t('Unknown', 'غير معروف'),
    };
    $statusReason = match ($status['status'] ?? '') {
        'active'                 => null,
        'license_not_installed'  => $t('License file not installed. Upload nexvary-license.json and nexvary-license.sig to storage/app/.', 'ملف الترخيص غير مثبّت. يرجى رفع nexvary-license.json و nexvary-license.sig إلى storage/app/.'),
        'license_not_found'      => $t('License file not found on this server.', 'ملف الترخيص غير موجود على هذا الخادم.'),
        'license_unreadable'     => $t('License file could not be read. Check file permissions.', 'تعذّر قراءة ملف الترخيص. تحقق من صلاحيات الملف.'),
        default                  => $t('License verification failed: '.$status['status'], 'فشل التحقق من الترخيص: '.$status['status']),
    };
@endphp

<div class="owner-content">

@if(!$issued)
<div class="panel wide" role="alert">
    <h2 class="card-icon-row"><img src="/assets/admin/icons/shield.svg" class="card-icon" alt="">{{ $t('License required', 'يلزم الترخيص') }}</h2>
    <p>{{ $statusReason ?? $t('No commercial license is installed.', 'لا يوجد ترخيص تجاري مثبّت.') }}</p>
    <p class="help-note">{{ $t('To activate SiteOS, obtain a license from nexvary.com and install the two license files in the storage/app directory on your server.', 'للتفعيل، احصل على ترخيص من nexvary.com وثبّت ملفَّي الترخيص في مجلد storage/app على خادمك.') }}</p>
</div>
@else

<div class="score-grid">
    <div class="panel">
        <h2><img src="/assets/admin/icons/verified.svg" class="card-icon" alt="">{{ $t('Status', 'الحالة') }}</h2>
        <strong style="color:{{ $active ? '#8de9bd' : '#f87171' }}">{{ $active ? $t('Active', 'نشط') : $t('Inactive', 'غير نشط') }}</strong>
    </div>
    <div class="panel">
        <h2><img src="/assets/admin/icons/command.svg" class="card-icon" alt="">{{ $t('Edition', 'الإصدار') }}</h2>
        <strong>{{ $editionLabel }}</strong>
    </div>
    <div class="panel">
        <h2><img src="/assets/admin/icons/updates.svg" class="card-icon" alt="">{{ $t('Updates', 'التحديثات') }}</h2>
        <strong style="color:{{ ($status['updates_active'] ?? false) ? '#8de9bd' : '#f87171' }}">
            {{ ($status['updates_active'] ?? false) ? $t('Entitled', 'مؤهّل') : $t('Expired', 'منتهي') }}
        </strong>
    </div>
    <div class="panel">
        <h2><img src="/assets/admin/icons/users.svg" class="card-icon" alt="">{{ $t('Support', 'الدعم') }}</h2>
        <strong style="color:{{ ($status['support_active'] ?? false) ? '#8de9bd' : '#94a3b8' }}">
            {{ ($status['support_active'] ?? false) ? $t('Active', 'نشط') : $t('Expired', 'منتهي') }}
        </strong>
    </div>
</div>

<div class="panel wide">
    <h2><img src="/assets/admin/icons/connections.svg" class="card-icon" alt="">{{ $t('License details', 'تفاصيل الترخيص') }}</h2>
    <table style="width:100%;border-collapse:collapse">
        <tbody>
        <tr><th style="text-align:start;padding:10px 0;width:40%;font-size:12px;color:#8899aa;font-weight:600;border-bottom:1px solid #2d3a4a">{{ $t('License ID', 'معرّف الترخيص') }}</th><td style="padding:10px 0;border-bottom:1px solid #2d3a4a;font-size:13px" dir="ltr">{{ $status['id'] ?? '—' }}</td></tr>
        <tr><th style="text-align:start;padding:10px 0;font-size:12px;color:#8899aa;font-weight:600;border-bottom:1px solid #2d3a4a">{{ $t('Licensed domain', 'النطاق المرخّص') }}</th><td style="padding:10px 0;border-bottom:1px solid #2d3a4a;font-size:13px" dir="ltr">{{ $status['domain'] ?? '—' }}</td></tr>
        <tr><th style="text-align:start;padding:10px 0;font-size:12px;color:#8899aa;font-weight:600;border-bottom:1px solid #2d3a4a">{{ $t('Activated', 'تاريخ التفعيل') }}</th><td style="padding:10px 0;border-bottom:1px solid #2d3a4a;font-size:13px" dir="ltr">{{ $status['activated_at'] ?? '—' }}</td></tr>
        <tr><th style="text-align:start;padding:10px 0;font-size:12px;color:#8899aa;font-weight:600;border-bottom:1px solid #2d3a4a">{{ $t('Updates until', 'التحديثات حتى') }}</th><td style="padding:10px 0;border-bottom:1px solid #2d3a4a;font-size:13px" dir="ltr">{{ $status['updates_until'] ?? '—' }}</td></tr>
        <tr><th style="text-align:start;padding:10px 0;font-size:12px;color:#8899aa;font-weight:600">{{ $t('Support until', 'الدعم حتى') }}</th><td style="padding:10px 0;font-size:13px" dir="ltr">{{ $status['support_until'] ?? '—' }}</td></tr>
        </tbody>
    </table>
</div>

@if(!($status['updates_active'] ?? false))
<div class="panel wide" role="status">
    <p class="notice">{{ $t('Your update entitlement has expired. The website continues to operate normally. To receive future updates, renew your SiteOS subscription at nexvary.com.', 'انتهت صلاحية تحديثاتك. يستمر الموقع في العمل بشكل طبيعي. للحصول على تحديثات مستقبلية، جدّد اشتراك SiteOS على nexvary.com.') }}</p>
</div>
@endif

@if(!($status['support_active'] ?? false))
<div class="panel wide">
    <p class="help-note">{{ $t('Support entitlement has ended. The software continues to operate. Contact nexvary.com to renew support access.', 'انتهت صلاحية الدعم. تستمر البرمجيات في العمل. تواصل مع nexvary.com لتجديد الدعم.') }}</p>
</div>
@endif

@endif

</div>
@endsection
