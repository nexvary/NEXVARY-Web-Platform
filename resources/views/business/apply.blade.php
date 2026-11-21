@extends('public.layout')
@section('title', $ar ? 'تقديم طلب | NEXVARY Business Launch' : 'Apply | NEXVARY Business Launch')
@section('canonical', 'https://nexvary.com/services/request')
@section('content')
@php($ar = app()->getLocale() === 'ar')
@php use App\Support\PublicLocales; @endphp
<div class="nb-page">
<div class="nb-page-header">
  <p class="nc-eyebrow">{{ $ar ? 'تقديم الطلب' : 'APPLICATION' }}</p>
  <h1>{{ $ar ? 'ابدأ مشروعك خطوة بخطوة.' : 'Start Your Business. Step by Step.' }}</h1>
</div>
<div class="nb-page-body">
<div class="nb-wizard">
  {{-- Steps indicator --}}
  <nav class="nb-wizard-steps" aria-label="{{ $ar ? 'خطوات الطلب' : 'Application steps' }}">
    @foreach($ar ? ['معلوماتك','الخدمات','تفاصيل الشركة','الموقع الرقمي','المراجعة'] : ['Your Info','Services','Company','Digital','Review'] as $i => $label)
    <span class="nb-wizard-step {{ ($step === $i+1) ? 'active' : (($step > $i+1) ? 'done' : '') }}">{{ $i+1 }}. {{ $label }}</span>
    @endforeach
  </nav>

  <form method="POST" action="{{ route('business.apply.store') }}" novalidate>
    @csrf
    <input type="hidden" name="step" value="{{ $step }}">

    @if($errors->any())
    <div class="nb-important-note" role="alert">
      @foreach($errors->all() as $error)<p style="margin:4px 0">{{ $error }}</p>@endforeach
    </div>
    @endif

    @if($step === 1)
    {{-- Step 1: Customer Information --}}
    <h2>{{ $ar ? 'معلوماتك الشخصية' : 'Your Information' }}</h2>
    <div class="nb-form-grid">
      <div class="nb-form-group">
        <label for="customer_name">{{ $ar ? 'الاسم الكامل *' : 'Full Name *' }}</label>
        <input id="customer_name" name="customer_name" type="text" required maxlength="200" value="{{ old('customer_name', $draft['customer_name'] ?? '') }}">
      </div>
      <div class="nb-form-group">
        <label for="customer_email">{{ $ar ? 'البريد الإلكتروني *' : 'Email Address *' }}</label>
        <input id="customer_email" name="customer_email" type="email" required maxlength="254" value="{{ old('customer_email', $draft['customer_email'] ?? '') }}" dir="ltr">
      </div>
    </div>
    <div class="nb-form-grid">
      <div class="nb-form-group">
        <label for="customer_country">{{ $ar ? 'بلد الإقامة' : 'Country of Residence' }}</label>
        <input id="customer_country" name="customer_country" type="text" maxlength="2" placeholder="{{ $ar ? 'مثال: SA' : 'e.g. US' }}" value="{{ old('customer_country', $draft['customer_country'] ?? '') }}" dir="ltr">
      </div>
      <div class="nb-form-group">
        <label for="customer_type">{{ $ar ? 'نوع العميل *' : 'Customer Type *' }}</label>
        <select id="customer_type" name="customer_type" required>
          @foreach($ar ? ['individual'=>'فرد','company'=>'شركة','freelancer'=>'مستقل','startup'=>'ناشئة'] : ['individual'=>'Individual','company'=>'Existing Company','freelancer'=>'Freelancer','startup'=>'Startup'] as $val => $label)
          <option value="{{ $val }}" {{ old('customer_type', $draft['customer_type'] ?? 'individual') === $val ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
      </div>
    </div>
    <div class="nb-form-group">
      <label>{{ $ar ? 'اللغة المفضلة *' : 'Preferred Language *' }}</label>
      <div style="display:flex;gap:16px;margin-top:4px">
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="radio" name="preferred_language" value="en" {{ old('preferred_language', $draft['preferred_language'] ?? 'en') === 'en' ? 'checked' : '' }}> English</label>
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="radio" name="preferred_language" value="ar" {{ old('preferred_language', $draft['preferred_language'] ?? 'en') === 'ar' ? 'checked' : '' }}> العربية</label>
      </div>
    </div>

    @elseif($step === 2)
    {{-- Step 2: Select Services --}}
    <h2>{{ $ar ? 'اختر خدماتك' : 'Select Your Services' }}</h2>
    <p style="color:#8a9aaa;font-size:14px;margin-bottom:20px">{{ $ar ? 'اختر الخدمات التي تحتاجها. يمكنك تحديد خدمة واحدة أو أكثر.' : 'Select the services you need. You may choose one or more.' }}</p>
    <div class="nb-service-selector">
      @foreach($services as $service)
      @if($service->purchasable && !$service->quote_only)
      <label class="nb-service-option">
        <input type="checkbox" name="service_ids[]" value="{{ $service->id }}"
          {{ in_array($service->id, old('service_ids', $draft['service_ids'] ?? [])) ? 'checked' : '' }}>
        <div class="nb-service-option-info">
          <div class="nb-service-option-name">{{ $service->localName($ar ? 'ar' : 'en') }}</div>
          <div class="nb-service-option-desc">{{ $service->localShortDescription($ar ? 'ar' : 'en') }}</div>
        </div>
        @if($service->price_usd)
        <span class="nb-service-option-price">${{ number_format((float)$service->price_usd, 0) }}</span>
        @endif
      </label>
      @endif
      @endforeach
    </div>
    @if($bundle)
    <div class="nb-bundle-card" style="margin-top:24px">
      <span class="nb-bundle-badge">{{ $ar ? 'باقة' : 'BUNDLE' }}</span>
      <h3>{{ $bundle->localName($ar ? 'ar' : 'en') }}</h3>
      @if($bundle->price_approved && $bundle->bundle_price_usd)
      <div class="nb-bundle-price">${{ number_format((float)$bundle->bundle_price_usd, 0) }}</div>
      @else
      <div class="nb-quote-badge">{{ $ar ? 'اطلب عرض سعر' : 'Request a Quote' }}</div>
      @endif
      <input type="hidden" name="bundle_id" value="{{ old('bundle_id', request()->query('bundle')) }}">
    </div>
    @endif

    @elseif($step === 3)
    {{-- Step 3: Company Details --}}
    <h2>{{ $ar ? 'تفاصيل الشركة' : 'Company Details' }}</h2>
    <div class="nb-form-group">
      <label for="company_name_preferred">{{ $ar ? 'اسم الشركة المفضل' : 'Preferred Company Name' }}</label>
      <input id="company_name_preferred" name="company_name_preferred" type="text" maxlength="200" value="{{ old('company_name_preferred', $draft['company_name_preferred'] ?? '') }}">
    </div>
    <div class="nb-form-grid">
      <div class="nb-form-group">
        <label for="company_name_alt1">{{ $ar ? 'بديل الاسم 1' : 'Alternative Name 1' }}</label>
        <input id="company_name_alt1" name="company_name_alt1" type="text" maxlength="200" value="{{ old('company_name_alt1', $draft['company_name_alt1'] ?? '') }}">
      </div>
      <div class="nb-form-group">
        <label for="company_name_alt2">{{ $ar ? 'بديل الاسم 2' : 'Alternative Name 2' }}</label>
        <input id="company_name_alt2" name="company_name_alt2" type="text" maxlength="200" value="{{ old('company_name_alt2', $draft['company_name_alt2'] ?? '') }}">
      </div>
    </div>
    <div class="nb-form-grid">
      <div class="nb-form-group">
        <label for="entity_type">{{ $ar ? 'نوع الكيان القانوني' : 'Entity Type' }}</label>
        <select id="entity_type" name="entity_type">
          <option value="">{{ $ar ? '— غير محدد بعد —' : '— Not decided yet —' }}</option>
          <option value="llc" {{ old('entity_type', $draft['entity_type'] ?? '') === 'llc' ? 'selected' : '' }}>LLC</option>
          <option value="corporation" {{ old('entity_type', $draft['entity_type'] ?? '') === 'corporation' ? 'selected' : '' }}>Corporation</option>
        </select>
      </div>
      <div class="nb-form-group">
        <label>{{ $ar ? 'الشركة مسجّلة مسبقًا؟' : 'Company already formed?' }}</label>
        <div style="display:flex;gap:16px;padding-top:12px">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="radio" name="company_already_formed" value="0" {{ !old('company_already_formed', $draft['company_already_formed'] ?? 0) ? 'checked' : '' }}> {{ $ar ? 'لا' : 'No' }}</label>
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="radio" name="company_already_formed" value="1" {{ old('company_already_formed', $draft['company_already_formed'] ?? 0) ? 'checked' : '' }}> {{ $ar ? 'نعم' : 'Yes' }}</label>
        </div>
      </div>
    </div>
    <div class="nb-form-group">
      <label for="business_activity">{{ $ar ? 'النشاط التجاري' : 'Business Activity' }}</label>
      <textarea id="business_activity" name="business_activity" maxlength="500">{{ old('business_activity', $draft['business_activity'] ?? '') }}</textarea>
    </div>

    @elseif($step === 4)
    {{-- Step 4: Digital Services --}}
    <h2>{{ $ar ? 'الخدمات الرقمية' : 'Digital Services' }}</h2>
    <div class="nb-form-group">
      <label for="desired_domain">{{ $ar ? 'اسم الدومين المطلوب' : 'Desired Domain Name' }}</label>
      <input id="desired_domain" name="desired_domain" type="text" maxlength="255" placeholder="example.com" dir="ltr" value="{{ old('desired_domain', $draft['desired_domain'] ?? '') }}">
    </div>
    <div class="nb-form-grid">
      <div class="nb-form-group">
        <label>{{ $ar ? 'تملك الدومين بالفعل؟' : 'Domain already owned?' }}</label>
        <div style="display:flex;gap:16px;padding-top:12px">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="radio" name="domain_already_owned" value="0" {{ !old('domain_already_owned', $draft['domain_already_owned'] ?? 0) ? 'checked' : '' }}> {{ $ar ? 'لا' : 'No' }}</label>
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="radio" name="domain_already_owned" value="1" {{ old('domain_already_owned', $draft['domain_already_owned'] ?? 0) ? 'checked' : '' }}> {{ $ar ? 'نعم' : 'Yes' }}</label>
        </div>
      </div>
      <div class="nb-form-group">
        <label>{{ $ar ? 'تملك استضافة بالفعل؟' : 'Hosting already owned?' }}</label>
        <div style="display:flex;gap:16px;padding-top:12px">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="radio" name="hosting_already_owned" value="0" {{ !old('hosting_already_owned', $draft['hosting_already_owned'] ?? 0) ? 'checked' : '' }}> {{ $ar ? 'لا' : 'No' }}</label>
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="radio" name="hosting_already_owned" value="1" {{ old('hosting_already_owned', $draft['hosting_already_owned'] ?? 0) ? 'checked' : '' }}> {{ $ar ? 'نعم' : 'Yes' }}</label>
        </div>
      </div>
    </div>
    <div class="nb-form-grid">
      <div class="nb-form-group">
        <label for="website_language">{{ $ar ? 'لغة الموقع' : 'Website Language' }}</label>
        <select id="website_language" name="website_language">
          <option value="">{{ $ar ? '— غير محدد —' : '— Not decided —' }}</option>
          <option value="en" {{ old('website_language', $draft['website_language'] ?? '') === 'en' ? 'selected' : '' }}>English</option>
          <option value="ar" {{ old('website_language', $draft['website_language'] ?? '') === 'ar' ? 'selected' : '' }}>العربية</option>
          <option value="both" {{ old('website_language', $draft['website_language'] ?? '') === 'both' ? 'selected' : '' }}>{{ $ar ? 'ثنائي اللغة' : 'Bilingual' }}</option>
        </select>
      </div>
      <div class="nb-form-group">
        <label for="siteos_package">{{ $ar ? 'باقة SiteOS' : 'SiteOS Package' }}</label>
        <select id="siteos_package" name="siteos_package">
          <option value="none">{{ $ar ? 'بدون SiteOS' : 'No SiteOS' }}</option>
          <option value="standard" {{ old('siteos_package', $draft['siteos_package'] ?? '') === 'standard' ? 'selected' : '' }}>SiteOS Standard ($49)</option>
          <option value="assisted" {{ old('siteos_package', $draft['siteos_package'] ?? '') === 'assisted' ? 'selected' : '' }}>SiteOS Assisted ($99)</option>
        </select>
      </div>
    </div>

    @elseif($step === 5)
    {{-- Step 5: Review & Consent --}}
    <h2>{{ $ar ? 'المراجعة والموافقة' : 'Review and Consent' }}</h2>
    <div style="padding:20px;border:1px solid #2a3a4a;border-radius:12px;background:#0d1118;margin-bottom:20px;font-size:14px;color:#b8c8d8;line-height:1.8">
      <p><strong>{{ $ar ? 'الخدمات المختارة:' : 'Selected Services:' }}</strong></p>
      @foreach($draft['service_ids'] ?? [] as $sid)
      @php($svc = $services->firstWhere('id', $sid))
      @if($svc)<p>✓ {{ $svc->localName($ar ? 'ar' : 'en') }}@if($svc->price_usd) — ${{ number_format((float)$svc->price_usd, 0) }}@endif</p>@endif
      @endforeach
    </div>

    <div class="nb-important-note" style="margin-bottom:20px">
      <p>{{ $ar ? 'نيكسفاري تقدم مساعدة إدارية وتقنية — ليست مشورة قانونية أو ضريبية أو مالية. نتائج قبول الطلبات الحكومية، وأرقام EIN، وفتح الحسابات البنكية تعتمد على جهات خارجية لا تتحكم فيها نيكسفاري.' : 'Nexvary provides administrative and technical assistance — not legal, tax, or financial advice. Government filing approvals, EIN issuance, and bank account opening depend on third parties outside Nexvary's control.' }}</p>
    </div>

    <div class="nb-form-group">
      <label style="display:flex;gap:12px;align-items:flex-start;cursor:pointer">
        <input type="checkbox" name="consent_terms" value="1" required {{ old('consent_terms') ? 'checked' : '' }} style="margin-top:3px">
        <span>{{ $ar ? 'أوافق على شروط الخدمة وسياسة الخصوصية، وأفهم أن نيكسفاري تقدم مساعدة إدارية لا مشورة قانونية.' : 'I agree to the terms of service and privacy policy, and I understand that Nexvary provides administrative assistance, not legal advice.' }}</span>
      </label>
    </div>
    <div class="nb-form-group">
      <label style="display:flex;gap:12px;align-items:flex-start;cursor:pointer">
        <input type="checkbox" name="consent_scope" value="1" required {{ old('consent_scope') ? 'checked' : '' }} style="margin-top:3px">
        <span>{{ $ar ? 'أفهم نطاق كل خدمة والرسوم الإضافية المحتملة ولا أضمن نيكسفاري أي نتائج حكومية أو مالية.' : 'I understand the scope of each service, potential additional fees, and that Nexvary does not guarantee any government or financial outcomes.' }}</span>
      </label>
    </div>
    @endif

    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:32px;padding-top:24px;border-top:1px solid #1a2a2a">
      @if($step > 1)
      <a class="nb-btn-secondary" href="{{ route('business.apply') }}?step={{ $step - 1 }}">{{ $ar ? 'السابق' : 'Back' }}</a>
      @else
      <span></span>
      @endif
      <button type="submit" class="nb-btn-primary">
        {{ $step >= 5 ? ($ar ? 'إرسال الطلب' : 'Submit Application') : ($ar ? 'التالي' : 'Continue') }}
      </button>
    </div>
  </form>
</div>
</div>
</div>
@endsection
