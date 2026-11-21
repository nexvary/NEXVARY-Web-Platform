@extends('public.layout')
@section('title', $ar ? 'NEXVARY Business Launch | إطلاق شركتك الأمريكية' : 'NEXVARY Business Launch | US Company Formation & Website Setup')
@section('description', $ar ? 'من فكرتك الأولى إلى شركتك الأمريكية وموقعك الإلكتروني — تأسيس الشركة في وايومنغ ومساعدة EIN وإعداد الموقع.' : 'From your first idea to your US company and professional website. Wyoming company formation, EIN assistance, domain, hosting, and website setup.')
@section('canonical', 'https://nexvary.com/services/business-launch')
@push('head')
<link rel="preload" as="style" href="{{ Vite::asset('resources/css/business.css') }}">
@endpush
@section('content')
@php($ar = app()->getLocale() === 'ar')
@php($locale = $ar ? 'ar' : 'en')
@php use App\Support\PublicLocales; @endphp

{{-- HERO --}}
<section class="nb-hero" aria-labelledby="biz-hero-title">
<div class="nb-hero-copy">
  <p class="nc-eyebrow">{{ $ar ? 'NEXVARY BUSINESS LAUNCH' : 'NEXVARY BUSINESS LAUNCH' }}</p>
  <h1 id="biz-hero-title">
    {{ $ar ? 'ابدأ شركتك الأمريكية من الصفر.' : 'Launch Your US Business from Zero.' }}
    <span>{{ $ar ? 'خطوة بخطوة، معك في كل مرحلة.' : 'Step by step. One provider.' }}</span>
  </h1>
  <p class="nb-lead">{{ $ar ? 'تأسيس الشركة، تسجيل الدومين، إعداد الاستضافة، تثبيت الموقع، ومساعدة التقدم لرقم EIN — كل ذلك من مكان واحد.' : 'Company formation, business naming, domain registration, hosting configuration, professional website setup, and EIN application assistance — organized in one guided service.' }}</p>
  <div class="nb-hero-actions">
    <a class="nb-btn-primary" href="{{ route('business.apply') }}{{ PublicLocales::suffix() }}">{{ $ar ? 'ابدأ مشروعك' : 'Start Your Business' }}</a>
    <a class="nb-btn-secondary" href="{{ route('business.pricing') }}{{ PublicLocales::suffix() }}">{{ $ar ? 'استعرض الخدمات' : 'Explore Services' }}</a>
  </div>
</div>
</section>

{{-- TRUST BAND --}}
<section class="nb-trust" aria-label="{{ $ar ? 'لماذا نيكسفاري' : 'Why Nexvary' }}">
  @foreach([
    ['shield', $ar ? 'ملكية الأصول للعميل' : 'Your Assets, Your Ownership', $ar ? 'الدومين والاستضافة والشركة وحساباتها تُسجَّل بإسمك أنت.' : 'Domain, hosting, company, and all accounts are registered in your name.'],
    ['code', $ar ? 'أتعاب واضحة ومنفصلة' : 'Transparent, Separated Fees', $ar ? 'رسوم نيكسفاري، رسوم الولاية، ورسوم الجهات الخارجية — كلها مُبيَّنة بشكل منفصل.' : 'Nexvary fees, state fees, and third-party charges are always listed separately.'],
    ['light', $ar ? 'مساعدة إدارية لا مشورة قانونية' : 'Administrative Help, Not Legal Advice', $ar ? 'نيكسفاري تقدم مساعدة إدارية وتقنية. ولا تُمثّل اتصالًا قانونيًا بمصالح تجارية.' : 'Nexvary provides administrative and technical assistance, not legal, tax, or financial advice.'],
  ] as [$icon, $title, $desc])
  <div class="nb-trust-item">
    <div class="nb-trust-icon">@include('public.icon', ['icon' => $icon])</div>
    <div><h3>{{ $title }}</h3><p>{{ $desc }}</p></div>
  </div>
  @endforeach
</section>

{{-- SERVICES GRID --}}
<section class="nb-services" aria-labelledby="services-title">
<div class="nc-heading nb-section-title">
  <p class="nc-eyebrow">{{ $ar ? 'الخدمات المتاحة' : 'AVAILABLE SERVICES' }}</p>
  <h2 id="services-title">{{ $ar ? 'خدمات فردية أو باقة متكاملة.' : 'Individual services or a complete bundle.' }}</h2>
  <p>{{ $ar ? 'اختر ما تحتاجه فقط، أو احصل على الباقة الكاملة بسعر مخفّض.' : 'Select only what you need, or request the complete bundle at a reduced total.' }}</p>
</div>

@if($services->isNotEmpty())
<div class="nb-services-grid">
  @foreach($services as $service)
  <a class="nb-service-card" href="{{ route('business.service.' . $service->slug) }}{{ PublicLocales::suffix() }}">
    <p class="nc-eyebrow">{{ strtoupper($service->category) }}</p>
    <h3>{{ $service->localName($locale) }}</h3>
    <p style="color:#8a9aaa;font-size:14px;line-height:1.65;margin-top:8px;flex:1">{{ $service->localShortDescription($locale) }}</p>
    <div class="nb-service-price">
      @if($service->price_usd && !$service->quote_only)
        ${{ number_format((float)$service->price_usd, 0) }}
        @if($service->third_party_fee_usd)
          <small>{{ $ar ? '+ رسوم جهات خارجية' : '+ third-party fees' }}</small>
        @endif
      @else
        <span class="nb-quote-badge">{{ $ar ? 'بالاتفاق' : 'Quote on request' }}</span>
      @endif
    </div>
  </a>
  @endforeach
</div>
@else
<p style="color:#607888">{{ $ar ? 'جارٍ تهيئة كتالوج الخدمات. تواصل معنا مباشرة للاستفسار.' : 'Service catalog is being configured. Contact us directly to inquire.' }}</p>
@endif
</section>

{{-- FEATURED BUNDLE --}}
@if($bundle && $bundle->active)
<section class="nc-section" style="background:#08100a" aria-labelledby="bundle-title">
<div class="nc-heading nb-section-title">
  <p class="nc-eyebrow">{{ $ar ? 'الباقة المتكاملة' : 'COMPLETE BUNDLE' }}</p>
  <h2 id="bundle-title">{{ $bundle->localName($locale) }}</h2>
</div>
<div class="nb-bundle-card">
  <span class="nb-bundle-badge">{{ $ar ? 'الباقة الموصى بها' : 'RECOMMENDED BUNDLE' }}</span>
  <p style="color:#b8c8d8;line-height:1.7;max-width:680px">{{ $ar ? 'باقة شاملة تضم تأسيس الشركة في وايومنغ، ومساعدة EIN، وإعداد الدومين والاستضافة، وتثبيت الموقع، وترخيص SiteOS.' : 'A complete bundle covering Wyoming company formation, EIN application assistance, domain and hosting setup, website installation, and a SiteOS license.' }}</p>
  <ul class="nb-bundle-services">
    @foreach($bundle->services as $item)
    @if($item->pivot->included)
    <li>{{ $item->localName($locale) }}</li>
    @endif
    @endforeach
  </ul>
  <div class="nb-bundle-price-row">
    @if($bundle->price_approved && $bundle->bundle_price_usd)
      <span class="nb-bundle-price">${{ number_format((float)$bundle->bundle_price_usd, 0) }}</span>
      <span class="nb-bundle-savings" style="color:#8a9aaa;font-size:13px">{{ $ar ? 'شامل رسوم الولاية والوكيل المسجّل للسنة الأولى' : 'includes state fees and first-year registered agent' }}</span>
    @else
      <span class="nb-quote-badge" style="font-size:18px;padding:8px 20px">{{ $ar ? 'اطلب عرض سعر' : 'Request a Quote' }}</span>
    @endif
  </div>
  <a class="nb-btn-primary" href="{{ route('business.apply') }}?bundle={{ $bundle->id }}{{ PublicLocales::suffix() }}">{{ $ar ? 'ابدأ بالباقة المتكاملة' : 'Start with Complete Bundle' }}</a>
</div>
</section>
@endif

{{-- PROCESS TIMELINE --}}
<section class="nb-process" aria-labelledby="process-title">
<div class="nc-heading nb-section-title">
  <p class="nc-eyebrow">{{ $ar ? 'مسار العمل' : 'HOW IT WORKS' }}</p>
  <h2 id="process-title">{{ $ar ? 'سبع مراحل من الفكرة إلى التسليم.' : 'Seven stages from idea to delivery.' }}</h2>
  <p style="color:#8a9aaa;max-width:580px">{{ $ar ? 'الترتيب الفعلي يعتمد على خدماتك المختارة ومتطلباتك. بعض المراحل تسير بالتوازي.' : 'The actual order depends on your selected services and requirements. Some stages proceed in parallel.' }}</p>
</div>
<ol class="nb-timeline">
  @foreach($ar ? [
    ['١','اسم العمل','اختيار اسم للشركة والدومين'],
    ['٢','نوع الكيان','LLC أو Corporation'],
    ['٣','التأسيس','الوكيل المسجّل والتقديم'],
    ['٤','رقم EIN','مساعدة التقدم لدى IRS'],
    ['٥','الدومين والاستضافة','ربط DNS وتفعيل HTTPS'],
    ['٦','تثبيت الموقع','SiteOS والإعداد الأولي'],
    ['٧','التسليم النهائي','المستندات وبيانات الدخول'],
  ] : [
    ['1','Business Naming','Company name and domain selection'],
    ['2','Entity Type','LLC or Corporation choice'],
    ['3','Formation','Registered agent and filing'],
    ['4','EIN Application','IRS application assistance'],
    ['5','Domain & Hosting','DNS setup and HTTPS'],
    ['6','Website Install','SiteOS and initial config'],
    ['7','Final Delivery','Documents and access handover'],
  ] as [$num, $title, $desc])
  <li class="nb-step">
    <span class="nb-step-num">{{ $num }}</span>
    <div><h4>{{ $title }}</h4><p>{{ $desc }}</p></div>
  </li>
  @endforeach
</ol>
</section>

{{-- CTA --}}
<section class="nc-contact-strip">
  <div>
    <p class="nc-eyebrow">{{ $ar ? 'ابدأ الآن' : 'GET STARTED' }}</p>
    <h2>{{ $ar ? 'جاهز لإطلاق مشروعك الأمريكي؟' : 'Ready to launch your US business?' }}</h2>
    <p>{{ $ar ? 'أرسل طلبك الآن واستلم ردًا خلال يوم عمل.' : 'Submit your request and receive a response within one business day.' }}</p>
  </div>
  <a class="nb-btn-primary" href="{{ route('business.apply') }}{{ PublicLocales::suffix() }}">{{ $ar ? 'ابدأ مشروعك' : 'Start Your Business' }}</a>
</section>
@endsection
