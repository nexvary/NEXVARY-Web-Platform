@extends('layouts.admin')
@section('title', 'Order ' . $order->reference)
@section('content')
<div class="nx-page-body nx-section">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:28px">
    <div>
      <p class="nc-eyebrow">ORDER</p>
      <h1 style="font-family:monospace;font-size:28px">{{ $order->reference }}</h1>
    </div>
    <span class="nb-status-badge" style="font-size:14px;padding:8px 16px">{{ $order->statusLabel() }}</span>
  </div>

  <div style="display:grid;grid-template-columns:2fr 1fr;gap:24px">
    {{-- Left column --}}
    <div>
      {{-- Customer info --}}
      <div class="nb-admin-section">
        <h3>Customer Information</h3>
        <dl style="display:grid;grid-template-columns:1fr 1fr;gap:16px;font-size:14px">
          <div><dt style="color:#607888">Name</dt><dd style="color:#e8edf5;margin:0">{{ $order->customer_name }}</dd></div>
          <div><dt style="color:#607888">Email</dt><dd style="color:#e8edf5;margin:0;direction:ltr">{{ $order->customer_email }}</dd></div>
          <div><dt style="color:#607888">Country</dt><dd style="color:#e8edf5;margin:0">{{ $order->customer_country ?? '—' }}</dd></div>
          <div><dt style="color:#607888">Type</dt><dd style="color:#e8edf5;margin:0">{{ $order->customer_type }}</dd></div>
          @if($order->company_name_preferred)
          <div><dt style="color:#607888">Company Name</dt><dd style="color:#e8edf5;margin:0">{{ $order->company_name_preferred }}</dd></div>
          <div><dt style="color:#607888">Entity Type</dt><dd style="color:#e8edf5;margin:0">{{ strtoupper($order->entity_type ?? '—') }}</dd></div>
          @endif
          @if($order->desired_domain)
          <div><dt style="color:#607888">Domain</dt><dd style="color:#e8edf5;margin:0;direction:ltr">{{ $order->desired_domain }}</dd></div>
          <div><dt style="color:#607888">SiteOS</dt><dd style="color:#e8edf5;margin:0">{{ $order->siteos_package ?? 'none' }}</dd></div>
          @endif
        </dl>
        @if($order->business_activity)
        <p style="margin-top:16px;font-size:14px;color:#8a9aaa"><strong style="color:#b8c8d8">Activity:</strong> {{ $order->business_activity }}</p>
        @endif
      </div>

      {{-- Services --}}
      <div class="nb-admin-section">
        <h3>Services & Pricing</h3>
        @foreach($order->items as $item)
        <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #1a2a2a;font-size:14px">
          <div>
            <span style="color:#e8edf5">{{ $item->service_snapshot_name }}</span>
            <span class="nb-status-badge" style="margin-inline-start:10px;font-size:11px">{{ $item->fulfillment_status }}</span>
          </div>
          <span style="color:#4adeaa">{{ $item->quoted_price_usd ? '$'.$item->quoted_price_usd : '—' }}</span>
        </div>
        @endforeach
        <div style="display:flex;justify-content:space-between;padding:16px 0 0;font-weight:700;font-size:16px;color:#4adeaa">
          <span>Grand Total</span>
          <span>${{ $order->quoted_grand_total ?? 'TBD' }}</span>
        </div>
      </div>

      {{-- Status update --}}
      <div class="nb-admin-section">
        <h3>Update Status</h3>
        <form method="POST" action="{{ route('admin.business.orders.status', $order->id) }}">
          @csrf @method('PATCH')
          <div class="nb-form-group" style="margin-bottom:12px">
            <label>New Status</label>
            <select name="status" style="width:100%;min-height:44px;border:1px solid #2a3a4a;border-radius:8px;background:#0d1118;color:#e8edf5;padding:0 12px">
              @foreach(\App\Models\BusinessOrder::STATUSES as $s)
              <option value="{{ $s }}" {{ $order->status === $s ? 'selected' : '' }}>{{ str_replace('_', ' ', ucfirst($s)) }}</option>
              @endforeach
            </select>
          </div>
          <div class="nb-form-group" style="margin-bottom:12px">
            <label>Note</label>
            <textarea name="note" style="width:100%;min-height:80px;border:1px solid #2a3a4a;border-radius:8px;background:#0d1118;color:#e8edf5;padding:10px 12px" required></textarea>
          </div>
          <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;margin-bottom:14px">
            <input type="checkbox" name="notify_customer" value="1"> Notify customer
          </label>
          <button type="submit" class="nb-btn-primary">Update Status</button>
        </form>
      </div>

      {{-- Upload document --}}
      <div class="nb-admin-section">
        <h3>Upload Document for Customer</h3>
        <form method="POST" action="{{ route('admin.business.orders.document', $order->id) }}" enctype="multipart/form-data">
          @csrf
          <div class="nb-form-grid" style="display:grid;grid-template-columns:2fr 1fr;gap:12px;margin-bottom:12px">
            <div class="nb-form-group" style="margin:0"><label>Label</label><input name="label" type="text" required maxlength="200" style="width:100%;min-height:44px;border:1px solid #2a3a4a;border-radius:8px;background:#0d1118;color:#e8edf5;padding:0 12px"></div>
            <div class="nb-form-group" style="margin:0"><label>File (max 10 MB)</label><input name="document" type="file" required style="width:100%;min-height:44px;border:1px solid #2a3a4a;border-radius:8px;background:#0d1118;color:#e8edf5;padding:10px 12px"></div>
          </div>
          <button type="submit" class="nb-btn-primary">Upload</button>
        </form>
      </div>
    </div>

    {{-- Right column --}}
    <div>
      {{-- Messages --}}
      <div class="nb-admin-section">
        <h3>Messages</h3>
        <div class="nb-message-thread" style="max-height:400px;overflow-y:auto;margin-bottom:16px">
          @foreach($order->messages as $msg)
          <div class="nb-message nb-from-{{ $msg->from }}" style="{{ $msg->from === 'nexvary' ? 'text-align:start' : 'text-align:end' }}">
            <div class="nb-message-author">{{ $msg->from === 'nexvary' ? 'Nexvary' : 'Customer' }}</div>
            <div class="nb-message-body">{{ $msg->body }}</div>
          </div>
          @endforeach
          @if($order->messages->isEmpty())<p style="color:#607888;font-size:13px;text-align:center">No messages yet.</p>@endif
        </div>
        <form method="POST" action="{{ route('admin.business.orders.message', $order->id) }}">
          @csrf
          <textarea name="body" style="width:100%;min-height:80px;border:1px solid #2a3a4a;border-radius:8px;background:#0d1118;color:#e8edf5;padding:10px 12px;margin-bottom:10px;font-size:13px" required placeholder="Message to customer..."></textarea>
          <button type="submit" class="nb-btn-primary" style="width:100%;justify-content:center">Send Message</button>
        </form>
      </div>

      {{-- Status history --}}
      <div class="nb-admin-section">
        <h3>Status History</h3>
        <div class="nb-timeline-history">
          @foreach($order->statusHistory->reverse() as $event)
          <div class="nb-timeline-event">
            <div class="nb-timeline-dot"></div>
            <div class="nb-timeline-event-body">
              <span class="nb-status-badge" style="font-size:11px">{{ str_replace('_', ' ', ucfirst($event->status)) }}</span>
              @if($event->note)<p class="nb-timeline-note" style="font-size:12px">{{ $event->note }}</p>@endif
              <p class="nb-timeline-time">{{ $event->created_at->format('Y-m-d H:i') }}</p>
            </div>
          </div>
          @endforeach
        </div>
      </div>

      {{-- Internal notes --}}
      <div class="nb-admin-section">
        <h3>Internal Notes</h3>
        <form method="POST" action="{{ route('admin.business.orders.notes', $order->id) }}">
          @csrf @method('PATCH')
          <textarea name="internal_notes" style="width:100%;min-height:120px;border:1px solid #2a3a4a;border-radius:8px;background:#0d1118;color:#e8edf5;padding:10px 12px;font-size:13px;margin-bottom:10px">{{ $order->internal_notes }}</textarea>
          <button type="submit" class="nb-btn-primary" style="width:100%;justify-content:center">Save Notes</button>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
