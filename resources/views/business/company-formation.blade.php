@extends('public.layout')
@section('title', $ar ? 'تأسيس شركة في وايومنغ | NEXVARY Business Launch' : 'Wyoming Company Formation | NEXVARY Business Launch')
@section('description', $ar ? 'مساعدة في تأسيس شركة LLC أو Corporation في ولاية وايومنغ. لا تقديم للمشورة القانونية.' : 'Assistance with forming an LLC or Corporation in Wyoming. Administrative support, not legal advice.')
@section('canonical', 'https://nexvary.com/services/company-formation')
@section('content')
@php($ar = app()->getLocale() === 'ar')
@php use App\Support\PublicLocales; @endphp
<div class="nb-page">
<div class="nb-page-header">
  <p class="nc-eyebrow">{{ $ar ? 'تأسيس الشركة' : 'COMPANY FORMATION' }}</p>
  <h1>{{ $ar ? 'تأسيس شركتك في وايومنغ.' : 'Wyoming Company Formation.' }}</h1>
  <p style="color:#8a9aaa;max-width:620px;margin-top:12px">{{ $ar ? 'مساعدة إدارية لتأسيس شركة LLC أو Corporation في ولاية وايومنغ — من البحث عن الاسم حتى استلام وثيقة التأسيس الرسمية.' : 'Administrative assistance to form an LLC or Corporation in Wyoming — from name availability search to receiving the official formation document.' }}</p>
</div>
<div class="nb-page-body">

  <div class="nb-section">
    <div class="nb-section-title"><p class="nc-eyebrow">{{ $ar ? 'ما يشمله' : 'WHAT'S INCLUDED' }}</p><h2>{{ $ar ? 'نطاق الخدمة' : 'Service Scope' }}</h2></div>
    <ul class="nb-scope-list">
      @foreach($ar ? [
        'بحث أولي في توافر اسم الشركة في وايومنغ',
        'مساعدتك في اختيار LLC أو Corporation',
        'جمع بيانات الشركة اللازمة للتقديم',
        'التنسيق مع الوكيل المسجّل والحصول على موافقته',
        'إعداد وثيقة التأسيس (Articles of Organization أو Incorporation)',
        'التقديم عبر الإجراء المعتمد في وايومنغ',
        'تسليم وثيقة التأسيس الرسمية وتفاصيل الإيداع',
        'شرح موجز للالتزامات الدورية بالولاية',
      ] : [
        'Initial company name availability search in Wyoming',
        'LLC or Corporation selection workflow',
        'Customer data collection for the filing',
        'Registered agent coordination and consent',
        'Preparation of Articles of Organization or Incorporation',
        'Filing through the authorized Wyoming process',
        'Delivery of the official formation document and filing details',
        'Basic explanation of ongoing state obligations',
      ] as $item)
      <li>{{ $item }}</li>
      @endforeach
    </ul>
  </div>

  <div class="nb-section">
    <div class="nb-section-title"><p class="nc-eyebrow">{{ $ar ? 'ما لا يشمله' : 'NOT INCLUDED' }}</p></div>
    <ul class="nb-scope-list nb-exclusion-list">
      @foreach($ar ? [
        'رسوم ولاية وايومنغ لتسجيل الشركة (تُدفع بشكل منفصل)',
        'رسوم الوكيل المسجّل السنوية (سنة أولى غالبًا مشمولة في الباقة، راجع التفاصيل)',
        'مشورة قانونية أو ضريبية أو مالية',
        'اختيار نوع الكيان القانوني بدلًا منك',
        'طلب EIN (متاح كخدمة منفصلة)',
        'فتح حساب بنكي تجاري',
      ] : [
        'Wyoming state filing fees (paid separately)',
        'Annual registered agent fees (first year often included in bundle — see details)',
        'Legal, tax, or financial advice',
        'Choosing the entity type on your behalf',
        'EIN application (available as a separate service)',
        'Business bank account opening',
      ] as $item)
      <li>{{ $item }}</li>
      @endforeach
    </ul>
  </div>

  <div class="nb-important-note">
    {{ $ar ? 'نيكسفاري تقدم مساعدة إدارية فقط. لا تُعدّ نيكسفاري مستشارًا قانونيًا ولا تمثّل اتصالًا بمحامٍ. اختيار نوع الكيان القانوني مسؤوليتك؛ استشر محاميًا إن احتجت مشورة قانونية.' : 'Nexvary provides administrative assistance only. Nexvary is not a law firm and this is not legal advice. The choice of entity type is your responsibility; consult an attorney if you need legal guidance.' }}
  </div>

  <div class="nb-section">
    <h2>{{ $ar ? 'مسار LLC مقابل Corporation' : 'LLC vs Corporation Workflow' }}</h2>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-top:20px">
      @foreach($ar ? [['LLC','شركة ذات مسؤولية محدودة','Articles of Organization'],['Corporation','شركة مساهمة','Articles of Incorporation']] : [['LLC','Limited Liability Company','Articles of Organization'],['Corporation','C-Corp or S-Corp','Articles of Incorporation']] as [$type,$label,$doc])
      <div style="padding:20px;border:1px solid #2a3a4a;border-radius:12px;background:#0d1118">
        <p class="nc-eyebrow">{{ $type }}</p>
        <h3>{{ $label }}</h3>
        <p style="color:#8a9aaa;font-size:14px">{{ $ar ? 'وثيقة التأسيس:' : 'Formation document:' }} <strong style="color:#78b8dc">{{ $doc }}</strong></p>
      </div>
      @endforeach
    </div>
  </div>

  <div style="text-align:center;padding:40px 0">
    <a class="nb-btn-primary" href="{{ route('business.apply') }}{{ PublicLocales::suffix() }}" style="display:inline-flex">{{ $ar ? 'اطلب خدمة تأسيس الشركة' : 'Request Company Formation' }}</a>
  </div>
</div>
</div>
@endsection
