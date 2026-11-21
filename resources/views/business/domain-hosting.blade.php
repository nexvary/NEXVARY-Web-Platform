@extends('public.layout')
@section('title', $ar ? 'إعداد الدومين والاستضافة | NEXVARY Business Launch' : 'Domain, DNS & Hosting Setup | NEXVARY Business Launch')
@section('canonical', 'https://nexvary.com/services/domain-hosting')
@section('description', $ar ? 'ربط الدومين بالاستضافة وضبط DNS وتفعيل HTTPS بشهادة SSL مجانية.' : 'Connect your domain to hosting, configure DNS, and install a free SSL certificate to enable HTTPS.')
@section('content')
@php($ar = app()->getLocale() === 'ar')
@php use App\Support\PublicLocales; @endphp
<div class="nb-page">
<div class="nb-page-header">
  <p class="nc-eyebrow">{{ $ar ? 'الدومين والاستضافة' : 'DOMAIN & HOSTING' }}</p>
  <h1>{{ $ar ? 'إعداد الدومين وDNS وHTTPS.' : 'Domain, DNS and HTTPS Setup.' }}</h1>
</div>
<div class="nb-page-body">
  <div class="nb-section">
    <ul class="nb-scope-list">
      @foreach($ar ? [
        'ربط الدومين بخادم الاستضافة',
        'ضبط سجلات DNS الصحيحة',
        'تثبيت شهادة SSL مجانية موثوقة عند توفرها',
        'تفعيل HTTPS والتحقق من إمكانية الوصول',
      ] : [
        'Connect your domain to hosting',
        'Configure the correct DNS records',
        'Install a free trusted SSL certificate when supported by the hosting provider',
        'Enable HTTPS and verify site accessibility',
      ] as $item)
      <li>{{ $item }}</li>
      @endforeach
    </ul>
    <div class="nb-important-note">
      {{ $ar ? 'شراء الدومين واشتراكات الاستضافة والشهادات المدفوعة ورسوم الجهات الخارجية مستقلة عن هذه الخدمة ما لم يُنص على خلاف ذلك.' : 'Domain purchase, hosting subscriptions, paid certificates, and third-party charges are separate from this service unless explicitly stated otherwise.' }}
    </div>
  </div>
  <div style="text-align:center;padding:32px 0">
    <a class="nb-btn-primary" href="{{ route('business.apply') }}{{ PublicLocales::suffix() }}" style="display:inline-flex">{{ $ar ? 'اطلب إعداد الدومين' : 'Request Domain Setup' }}</a>
  </div>
</div>
</div>
@endsection
