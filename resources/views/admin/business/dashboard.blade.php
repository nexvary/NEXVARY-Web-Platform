@extends('layouts.admin')
@section('title', 'Business Launch Dashboard')
@section('content')
<div class="nx-page-body nx-section">
  <div class="nx-section-title">
    <p class="nc-eyebrow">BUSINESS LAUNCH</p>
    <h1>إدارة خدمات تأسيس الأعمال</h1>
  </div>

  {{-- Stats --}}
  <div class="nc-grid" style="grid-template-columns:repeat(4,minmax(0,1fr));margin-bottom:32px">
    @foreach([
      ['awaiting_review','Awaiting Review','#d4a860'],
      ['awaiting_payment','Awaiting Payment','#78b8dc'],
      ['in_progress','In Progress','#4adeaa'],
      ['customer_action_required','Action Required','#f87171'],
    ] as [$status,$label,$color])
    <div class="nx-card" style="border-color:{{ $color }}33">
      <p class="nc-eyebrow" style="color:{{ $color }}">{{ $label }}</p>
      <p style="font-size:42px;font-weight:700;color:{{ $color }};font-family:Georgia,serif;margin:12px 0 0">{{ $counts[$status] ?? 0 }}</p>
    </div>
    @endforeach
  </div>

  {{-- Recent orders --}}
  <div class="nx-card" style="padding:0">
    <div style="padding:20px 24px;border-bottom:1px solid #2a3a4a;display:flex;justify-content:space-between;align-items:center">
      <h3 style="margin:0">Active Orders</h3>
      <a class="nx-btn nx-btn-primary" href="{{ route('admin.business.orders') }}">View All</a>
    </div>
    <table class="nb-orders-table">
      <thead><tr><th>Reference</th><th>Customer</th><th>Status</th><th>Submitted</th><th>Action</th></tr></thead>
      <tbody>
        @foreach($recent as $order)
        <tr>
          <td><a class="nb-ref-link" href="{{ route('admin.business.orders.show', $order->id) }}">{{ $order->reference }}</a></td>
          <td>{{ $order->customer_name }}<br><small style="color:#607888">{{ $order->customer_email }}</small></td>
          <td><span class="nb-status-badge">{{ $order->statusLabel() }}</span></td>
          <td style="font-size:12px;color:#607888">{{ $order->submitted_at?->diffForHumans() ?? '—' }}</td>
          <td><a class="nb-btn-secondary" style="min-height:36px;padding:6px 12px;font-size:12px" href="{{ route('admin.business.orders.show', $order->id) }}">Review</a></td>
        </tr>
        @endforeach
        @if($recent->isEmpty())
        <tr><td colspan="5" style="text-align:center;color:#607888;padding:32px">No active orders.</td></tr>
        @endif
      </tbody>
    </table>
  </div>
</div>
@endsection
