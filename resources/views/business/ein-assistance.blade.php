@extends('public.layout')
@section('title', $ar ? 'مساعدة رقم EIN | NEXVARY Business Launch' : 'EIN Application Assistance | NEXVARY Business Launch')
@section('description', $ar ? 'مساعدة إدارية في التقديم للحصول على رقم EIN من IRS. لا نضمن أوقات الإصدار.' : 'Administrative assistance with EIN application to the IRS. We do not guarantee issuance timelines.')
@section('canonical', 'https://nexvary.com/services/ein-assistance')
@section('content')
@php($ar = app()->getLocale() === 'ar')
@php use App\Support\PublicLocales; @endphp
<div class="nb-page">
<div class="nb-page-header">
  <p class="nc-eyebrow">{{ $ar ? 'مساعدة EIN' : 'EIN ASSISTANCE' }}</p>
  <h1>{{ $ar ? 'مساعدة التقدم لرقم EIN.' : 'EIN Application Assistance.' }}</h1>
  <p style="color:#8a9aaa;max-width:620px;margin-top:12px">{{ $ar ? 'رقم EIN هو الرقم الضريبي الفيدرالي لشركتك في الولايات المتحدة. تساعدك نيكسفاري في تجهيز النموذج المطلوب والتقديم بالطريقة الصحيحة.' : 'An EIN (Employer Identification Number) is your company's federal tax ID in the US. Nexvary helps you prepare the required form and submit through the correct procedure.' }}</p>
</div>
<div class="nb-page-body">
  <div class="nb-fee-note">
    <strong>{{ $ar ? 'تنبيه:' : 'Note:' }}</strong>
    {{ $ar ? 'لا تُحصّل دائرة الإيرادات الداخلية (IRS) أي رسوم لإصدار رقم EIN. السعر المُعروض هو رسوم خدمة نيكسفاري الإدارية فحسب.' : 'The IRS does not charge a fee to issue an EIN. The displayed price is Nexvary's administrative service fee only.' }}
  </div>

  <div class="nb-section">
    <div class="nb-section-title"><h2>{{ $ar ? 'نطاق الخدمة' : 'Service Scope' }}</h2></div>
    <ul class="nb-scope-list">
      @foreach($ar ? [
        'شرح المعلومات المطلوبة لتقديم الطلب',
        'تجهيز نموذج SS-4 حيثما ينطبق',
        'مراجعة التوافق مع وثائق تأسيس الشركة',
        'الحصول على التفويض اللازم من العميل',
        'التقديم عبر الإجراء المصرّح به من IRS',
        'تسليم تأكيد رقم EIN الرسمي عند استلامه',
      ] : [
        'Explain the information required for the application',
        'Prepare Form SS-4 where applicable',
        'Check consistency with company formation documents',
        'Obtain required customer authorization',
        'Submit through an IRS-permitted procedure',
        'Deliver the official EIN confirmation when received',
      ] as $item)
      <li>{{ $item }}</li>
      @endforeach
    </ul>
  </div>

  <div class="nb-important-note">
    {{ $ar ? 'لا نضمن إصدار رقم EIN في مدة محددة. لا تنتحل نيكسفاري صفة IRS ولا تدّعي الارتباط بها. بعض المتقدمين الدوليين لا يستطيعون استخدام نظام التقديم الإلكتروني لدى IRS؛ سنوضح الخيار المناسب لحالتك.' : 'We do not guarantee EIN issuance within a fixed timeframe. Nexvary is not affiliated with the IRS and does not claim to be. Some international applicants cannot use the IRS online application; we will clarify the appropriate method for your situation.' }}
  </div>

  <div style="text-align:center;padding:40px 0">
    <a class="nb-btn-primary" href="{{ route('business.apply') }}{{ PublicLocales::suffix() }}" style="display:inline-flex">{{ $ar ? 'اطلب مساعدة EIN' : 'Request EIN Assistance' }}</a>
  </div>
</div>
</div>
@endsection
