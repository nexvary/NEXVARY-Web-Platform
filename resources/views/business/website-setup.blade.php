@extends('public.layout')
@section('title', $ar ? 'تثبيت الموقع | NEXVARY Business Launch' : 'Website Setup | NEXVARY Business Launch')
@section('canonical', 'https://nexvary.com/services/website-setup')
@section('description', $ar ? 'تثبيت SiteOS وإعداد الموقع الأولي على استضافة العميل.' : 'SiteOS installation and initial website configuration on compatible customer hosting.')
@section('content')
@php($ar = app()->getLocale() === 'ar')
@php use App\Support\PublicLocales; @endphp
<div class="nb-page">
<div class="nb-page-header">
  <p class="nc-eyebrow">{{ $ar ? 'إعداد الموقع' : 'WEBSITE SETUP' }}</p>
  <h1>{{ $ar ? 'تثبيت SiteOS وإعداد الموقع.' : 'SiteOS Installation and Website Setup.' }}</h1>
</div>
<div class="nb-page-body">
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-top:32px">
    @foreach($ar ? [['SiteOS Standard','$49','ترخيص إنتاج واحد. التثبيت الذاتي. تحديثات لمدة 12 شهرًا. بدون دعم فردي.'],['SiteOS Assisted','$99','كل ما في Standard + تثبيت واحد على استضافة متوافقة + إعداد أولي + جلستا دعم بحد أقصى 30 دقيقة كل منهما.']] : [['SiteOS Standard','$49','One production license. Self-installation. 12 months of eligible updates. No individual support.'],['SiteOS Assisted','$99','Everything in Standard plus one installation on compatible hosting, basic configuration, and two 30-minute support sessions within 30 days.']] as [$name,$price,$desc])
    <div style="padding:28px;border:1px solid #2a3a4a;border-radius:16px;background:#0d1118">
      <h3 style="color:#f4ede0;margin:0 0 8px">{{ $name }}</h3>
      <div class="nb-price-amount" style="margin:12px 0">{{ $price }}</div>
      <p style="color:#8a9aaa;font-size:14px;line-height:1.65">{{ $desc }}</p>
      <a class="nb-btn-primary" style="margin-top:16px;display:inline-flex" href="{{ route('business.apply') }}{{ PublicLocales::suffix() }}">{{ $ar ? 'اطلب' : 'Request' }}</a>
    </div>
    @endforeach
  </div>
  <div class="nb-important-note" style="margin-top:28px">
    {{ $ar ? 'الباقة المساعدة تشمل تثبيتًا واحدًا وإعدادًا أوليًا محدودًا — لا تشمل تصميم موقع مخصص أو تطوير إضافي.' : 'The Assisted package includes one installation and limited initial configuration — it does not include custom website design or additional development.' }}
  </div>
</div>
</div>
@endsection
