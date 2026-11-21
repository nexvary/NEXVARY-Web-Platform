@extends('public.layout')
@section('title', $ar ? 'حالة الطلب | NEXVARY Business Launch' : 'Order Status | NEXVARY Business Launch')
@section('canonical', 'https://nexvary.com/services/order-status')
@section('content')
@php($ar = app()->getLocale() === 'ar')
@php use App\Support\PublicLocales; @endphp
<div class="nb-page">
<div class="nb-page-header">
  <p class="nc-eyebrow">{{ $ar ? 'حالة الطلب' : 'ORDER STATUS' }}</p>
  <h1>{{ $ar ? 'تتبّع طلبك.' : 'Track Your Order.' }}</h1>
</div>
<div class="nb-page-body">
<div style="max-width:520px">
  @if(!$order)
  <form method="GET" action="{{ route('business.order.status') }}" class="nb-form-group" style="margin-bottom:0">
    <div class="nb-form-group">
      <label for="ref">{{ $ar ? 'الرقم المرجعي للطلب *' : 'Order Reference Number *' }}</label>
      <input id="ref" name="ref" type="text" required placeholder="NBL-2026-0001" dir="ltr" value="{{ request('ref') }}">
    </div>
    <div class="nb-form-group">
      <label for="email">{{ $ar ? 'بريدك الإلكتروني *' : 'Your Email Address *' }}</label>
      <input id="email" name="email" type="email" required placeholder="you@example.com" dir="ltr" value="{{ request('email') }}">
    </div>
    @if($error)
    <div class="nb-important-note">{{ $error }}</div>
    @endif
    <button type="submit" class="nb-btn-primary" style="margin-top:8px;width:100%;justify-content:center">{{ $ar ? 'تحقق من حالة الطلب' : 'Check Order Status' }}</button>
  </form>
  @else
  <div class="nb-portal-header" style="padding:0 0 24px">
    <p class="nc-eyebrow">{{ $ar ? 'الطلب' : 'ORDER' }} <strong dir="ltr">{{ $order->reference }}</strong></p>
    <span class="nb-status-badge nb-status-{{ Str::replace('_', '-', $order->status) }}">{{ $order->statusLabel($ar ? 'ar' : 'en') }}</span>
  </div>

  <div class="nb-admin-section">
    <h3>{{ $ar ? 'الخدمات' : 'Services' }}</h3>
    @foreach($order->items as $item)
    <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #1a2a2a;font-size:14px;color:#b8c8d8">
      <span>{{ $item->service_snapshot_name }}</span>
      <span class="nb-status-badge" style="font-size:11px">{{ $item->fulfillment_status }}</span>
    </div>
    @endforeach
  </div>

  @if($order->statusHistory->isNotEmpty())
  <div class="nb-admin-section">
    <h3>{{ $ar ? 'سجل الحالات' : 'Status History' }}</h3>
    <div class="nb-timeline-history">
      @foreach($order->statusHistory as $event)
      <div class="nb-timeline-event">
        <div class="nb-timeline-dot"></div>
        <div class="nb-timeline-event-body">
          <span class="nb-status-badge nb-status-{{ Str::replace('_', '-', $event->status) }}">{{ $order->statusLabel($ar ? 'ar' : 'en') }}</span>
          @if($event->note)<p class="nb-timeline-note">{{ $event->note }}</p>@endif
          <p class="nb-timeline-time">{{ $event->created_at->diffForHumans() }}</p>
        </div>
      </div>
      @endforeach
    </div>
  </div>
  @endif

  @if($order->documents->where('direction','nexvary_delivery')->isNotEmpty())
  <div class="nb-admin-section">
    <h3>{{ $ar ? 'المستندات المُسلَّمة' : 'Delivered Documents' }}</h3>
    <div class="nb-document-list">
      @foreach($order->documents->where('direction','nexvary_delivery') as $doc)
      <div class="nb-document-item">
        <div class="nb-document-icon">📄</div>
        <span class="nb-document-name">{{ $doc->label }}</span>
        <span class="nb-document-size">{{ $doc->fileSizeLabel() }}</span>
        <a class="nb-btn-secondary" style="min-height:36px;padding:6px 12px;font-size:12px" href="{{ route('business.order.document', ['ref' => $order->reference, 'doc' => $doc->id]) }}?email={{ urlencode($order->customer_email) }}">{{ $ar ? 'تنزيل' : 'Download' }}</a>
      </div>
      @endforeach
    </div>
  </div>
  @endif
  @endif
</div>
</div>
</div>
@endsection
