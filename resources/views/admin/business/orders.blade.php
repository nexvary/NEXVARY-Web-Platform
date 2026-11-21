@extends('layouts.admin')
@section('title', 'Business Launch Orders')
@section('content')
<div class="nx-page-body nx-section">
  <div class="nx-section-title" style="display:flex;justify-content:space-between;align-items:flex-start">
    <div><p class="nc-eyebrow">ORDERS</p><h1>Business Launch Orders</h1></div>
  </div>

  {{-- Status filter --}}
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:24px">
    @foreach(array_merge(['all'], \App\Models\BusinessOrder::STATUSES) as $s)
    <a href="{{ route('admin.business.orders', ['status' => $s]) }}"
       style="padding:6px 14px;border-radius:999px;font-size:12px;font-family:Arial,sans-serif;font-weight:700;text-decoration:none;border:1px solid {{ $status === $s ? '#4adeaa' : '#2a3a4a' }};color:{{ $status === $s ? '#4adeaa' : '#8a9aaa' }};background:{{ $status === $s ? '#163322' : 'transparent' }}">
      {{ str_replace('_', ' ', ucfirst($s)) }}
    </a>
    @endforeach
  </div>

  <div class="nx-card" style="padding:0">
    <table class="nb-orders-table">
      <thead><tr><th>Reference</th><th>Customer</th><th>Services</th><th>Status</th><th>Total</th><th>Submitted</th></tr></thead>
      <tbody>
        @foreach($orders as $order)
        <tr>
          <td><a class="nb-ref-link" href="{{ route('admin.business.orders.show', $order->id) }}">{{ $order->reference }}</a></td>
          <td>{{ $order->customer_name }}<br><small style="color:#607888">{{ $order->customer_email }}</small></td>
          <td style="font-size:12px">{{ $order->items->pluck('service_snapshot_name')->join(', ') ?: '—' }}</td>
          <td><span class="nb-status-badge">{{ $order->statusLabel() }}</span></td>
          <td>${{ $order->quoted_grand_total ?? '—' }}</td>
          <td style="font-size:12px;color:#607888">{{ $order->submitted_at?->format('Y-m-d') ?? 'draft' }}</td>
        </tr>
        @endforeach
        @if($orders->isEmpty())
        <tr><td colspan="6" style="text-align:center;color:#607888;padding:32px">No orders found.</td></tr>
        @endif
      </tbody>
    </table>
    <div style="padding:16px 24px;border-top:1px solid #1a2a2a">{{ $orders->links() }}</div>
  </div>
</div>
@endsection
