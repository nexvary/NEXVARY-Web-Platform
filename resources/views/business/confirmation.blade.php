@extends('public.layout')
@section('title', $ar ? 'تم استلام طلبك | NEXVARY' : 'Application Received | NEXVARY')
@section('canonical', 'https://nexvary.com/services/request')
@section('content')
@php($ar = app()->getLocale() === 'ar')
@php use App\Support\PublicLocales; @endphp
<div class="nb-page" style="text-align:center;padding:120px 5% 80px">
  <div style="max-width:600px;margin:auto">
    <div style="width:80px;height:80px;border-radius:50%;background:#163322;border:2px solid #4adeaa;display:grid;place-items:center;font-size:36px;margin:0 auto 32px">✓</div>
    <p class="nc-eyebrow">{{ $ar ? 'تم الاستلام' : 'RECEIVED' }}</p>
    <h1>{{ $ar ? 'تم استلام طلبك بنجاح.' : 'Your Application Has Been Received.' }}</h1>
    <p style="color:#8a9aaa;line-height:1.8;margin:16px 0">
      {{ $ar ? 'رقمك المرجعي:' : 'Your reference number:' }} <strong dir="ltr" style="color:#4adeaa;font-family:monospace">{{ $order->reference }}</strong>
    </p>
    <p style="color:#8a9aaa;line-height:1.8;max-width:480px;margin:0 auto 32px">
      {{ $ar ? 'احتفظ بهذا الرقم للرجوع إليه. سيتواصل معك فريق نيكسفاري على عنوان بريدك الإلكتروني خلال يوم عمل واحد.' : 'Keep this reference number. The Nexvary team will contact you at your email address within one business day.' }}
    </p>
    <div style="display:flex;gap:14px;justify-content:center;flex-wrap:wrap">
      <a class="nb-btn-primary" href="{{ route('business.order.status') }}?ref={{ $order->reference }}&email={{ urlencode($order->customer_email) }}{{ PublicLocales::suffix() }}">{{ $ar ? 'تتبع طلبك' : 'Track Your Order' }}</a>
      <a class="nb-btn-secondary" href="{{ route('business.index') }}{{ PublicLocales::suffix() }}">{{ $ar ? 'العودة للخدمات' : 'Back to Services' }}</a>
    </div>
  </div>
</div>
@endsection
