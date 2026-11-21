@extends('public.layout')
@section('title', $ar ? 'أسعار خدمات إطلاق الأعمال | NEXVARY' : 'Business Launch Pricing | NEXVARY')
@section('description', $ar ? 'أسعار واضحة وشفافة لخدمات تأسيس الشركة ومساعدة EIN وإعداد الموقع. لا رسوم مخفية.' : 'Transparent pricing for company formation, EIN assistance, and website setup. No hidden fees.')
@section('canonical', 'https://nexvary.com/services/pricing')
@section('content')
@php($ar = app()->getLocale() === 'ar')
@php($locale = $ar ? 'ar' : 'en')
@php use App\Support\PublicLocales; @endphp
<div class="nb-page">
<div class="nb-page-header">
  <p class="nc-eyebrow">{{ $ar ? 'الأسعار' : 'PRICING' }}</p>
  <h1>{{ $ar ? 'أسعار واضحة. لا رسوم مخفية.' : 'Clear Pricing. No Hidden Fees.' }}</h1>
  <p style="color:#8a9aaa;max-width:580px;margin-top:12px">{{ $ar ? 'كل سعر يُبيّن بوضوح ما يشمله وما لا يشمله. رسوم الحكومة ورسوم الجهات الخارجية مذكورة بشكل منفصل.' : 'Every price clearly states what is included and what is not. Government and third-party fees are always listed separately.' }}</p>
</div>
<div class="nb-page-body">
  @if($services->isNotEmpty())
  <div class="nb-section">
    <h2>{{ $ar ? 'الخدمات الفردية' : 'Individual Services' }}</h2>
    <div class="nb-pricing-grid">
      @foreach($services as $service)
      <div class="nb-price-card {{ $service->slug === 'complete-bundle' ? 'nb-featured' : '' }}">
        <p class="nc-eyebrow" style="color:#78b8dc">{{ strtoupper($service->category) }}</p>
        <h3>{{ $service->localName($locale) }}</h3>
        <p style="color:#8a9aaa;font-size:14px;line-height:1.6">{{ $service->localShortDescription($locale) }}</p>
        @if($service->price_usd && !$service->quote_only)
          <div class="nb-price-amount">${{ number_format((float)$service->price_usd, 0) }} <span>{{ $ar ? 'رسوم نيكسفاري' : 'Nexvary service fee' }}</span></div>
          @if($service->third_party_fee_usd)
          <div style="font-size:13px;color:#d4a860;padding:8px 12px;background:#1a1612;border-radius:8px;margin-top:8px">
            + ${{ number_format((float)$service->third_party_fee_usd, 0) }} {{ $ar ? 'رسوم جهة خارجية' : 'third-party fees' }}
          </div>
          @endif
          @if($service->fee_note_en)
          <p style="font-size:12px;color:#607888;margin-top:8px">{{ $ar ? $service->fee_note_ar : $service->fee_note_en }}</p>
          @endif
        @else
          <div class="nb-quote-badge" style="font-size:14px;padding:8px 16px">{{ $ar ? 'بالاتفاق' : 'Quote on request' }}</div>
        @endif
        <a class="nb-btn-primary" style="margin-top:auto" href="{{ route('business.apply') }}?service={{ $service->id }}{{ PublicLocales::suffix() }}">{{ $ar ? 'اطلب هذه الخدمة' : 'Request This Service' }}</a>
      </div>
      @endforeach
    </div>
  </div>
  @endif

  @if($bundles->isNotEmpty())
  <div class="nb-section">
    <h2>{{ $ar ? 'الباقات' : 'Bundles' }}</h2>
    @foreach($bundles as $bundle)
    <div class="nb-bundle-card" style="margin-bottom:24px">
      <span class="nb-bundle-badge">{{ $ar ? 'باقة' : 'BUNDLE' }}</span>
      <h3 style="font-size:24px;color:#f4ede0;margin:0 0 12px">{{ $bundle->localName($locale) }}</h3>
      <ul class="nb-bundle-services">
        @foreach($bundle->services as $item)
        <li>{{ $item->localName($locale) }}</li>
        @endforeach
      </ul>
      @if($bundle->price_approved && $bundle->bundle_price_usd)
        <div class="nb-bundle-price-row">
          <span class="nb-bundle-price">${{ number_format((float)$bundle->bundle_price_usd, 0) }}</span>
          @php($sum = $bundle->individualServicesTotal())
          @if($sum > (float)$bundle->bundle_price_usd)
          <span class="nb-bundle-savings">{{ $ar ? 'بدلًا من' : 'vs' }} ${{ number_format($sum, 0) }} {{ $ar ? 'بشكل منفصل' : 'individually' }}</span>
          @endif
        </div>
      @else
        <div class="nb-quote-badge" style="font-size:18px;padding:8px 20px;display:inline-block;margin:20px 0">{{ $ar ? 'اطلب عرض سعر' : 'Request a Quote' }}</div>
      @endif
      <a class="nb-btn-primary" href="{{ route('business.apply') }}?bundle={{ $bundle->id }}{{ PublicLocales::suffix() }}">{{ $ar ? 'اطلب هذه الباقة' : 'Request This Bundle' }}</a>
    </div>
    @endforeach
  </div>
  @endif

  <div class="nb-important-note" style="margin-top:40px">
    <strong>{{ $ar ? 'تنبيه مهم:' : 'Important note:' }}</strong>
    {{ $ar ? 'تُمثّل أسعار نيكسفاري رسوم الخدمة الإدارية والتقنية فقط. رسوم الحكومة (ولاية وايومنغ وIRS) ورسوم الجهات الخارجية (الدومين، الاستضافة، الوكيل المسجّل) مُدرجة بشكل منفصل في كل خدمة. لا نضمن أوقات المعالجة أو قبول الطلبات من قِبل الجهات الحكومية.' : 'Nexvary prices represent the administrative and technical service fee only. Government fees (Wyoming state, IRS) and third-party charges (domain, hosting, registered agent) are listed separately for each service. We do not guarantee processing times or approval by government agencies.' }}
  </div>
</div>
</div>
@endsection
