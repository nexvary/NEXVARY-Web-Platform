@extends('layouts.admin')
@section('title', 'Business Service Catalog')
@section('content')
<div class="nx-page-body nx-section">
  <div class="nx-section-title"><p class="nc-eyebrow">CATALOG</p><h1>Service Catalog Management</h1></div>

  <div class="nb-admin-section">
    <h3>Services</h3>
    @foreach($services as $service)
    <details style="border-bottom:1px solid #1a2a2a;padding:12px 0">
      <summary style="cursor:pointer;font-size:15px;color:#e8edf5;display:flex;justify-content:space-between">
        {{ $service->name_en }}
        <span style="color:{{ $service->available ? '#4adeaa' : '#607888' }};font-size:12px">{{ $service->available ? 'Available' : 'Hidden' }}</span>
      </summary>
      <form method="POST" action="{{ route('admin.business.catalog.service', $service->id) }}" style="margin-top:16px;display:grid;grid-template-columns:1fr 1fr;gap:12px">
        @csrf @method('PATCH')
        <div class="nb-form-group" style="margin:0"><label>Name EN</label><input name="name_en" value="{{ $service->name_en }}" required maxlength="160" style="width:100%;min-height:44px;border:1px solid #2a3a4a;border-radius:8px;background:#0d1118;color:#e8edf5;padding:0 12px"></div>
        <div class="nb-form-group" style="margin:0"><label>Name AR</label><input name="name_ar" value="{{ $service->name_ar }}" required maxlength="160" dir="rtl" style="width:100%;min-height:44px;border:1px solid #2a3a4a;border-radius:8px;background:#0d1118;color:#e8edf5;padding:0 12px"></div>
        <div class="nb-form-group" style="margin:0"><label>Price USD</label><input name="price_usd" type="number" step="0.01" value="{{ $service->price_usd }}" min="0" style="width:100%;min-height:44px;border:1px solid #2a3a4a;border-radius:8px;background:#0d1118;color:#e8edf5;padding:0 12px"></div>
        <div class="nb-form-group" style="margin:0"><label>Third-Party Fee USD</label><input name="third_party_fee_usd" type="number" step="0.01" value="{{ $service->third_party_fee_usd }}" min="0" style="width:100%;min-height:44px;border:1px solid #2a3a4a;border-radius:8px;background:#0d1118;color:#e8edf5;padding:0 12px"></div>
        <div style="display:flex;gap:16px;grid-column:1/-1;padding-top:4px">
          <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer"><input type="checkbox" name="available" value="1" {{ $service->available ? 'checked' : '' }}> Available</label>
          <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer"><input type="checkbox" name="purchasable" value="1" {{ $service->purchasable ? 'checked' : '' }}> Purchasable</label>
          <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer"><input type="checkbox" name="quote_only" value="1" {{ $service->quote_only ? 'checked' : '' }}> Quote only</label>
          <button type="submit" class="nb-btn-primary" style="margin-inline-start:auto">Save</button>
        </div>
      </form>
    </details>
    @endforeach
  </div>

  @foreach($bundles as $bundle)
  <div class="nb-admin-section">
    <h3>Bundle: {{ $bundle->name_en }}</h3>
    <form method="POST" action="{{ route('admin.business.catalog.bundle', $bundle->id) }}" style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
      @csrf @method('PATCH')
      <div class="nb-form-group" style="margin:0"><label>Bundle Price USD</label><input name="bundle_price_usd" type="number" step="0.01" value="{{ $bundle->bundle_price_usd }}" min="0" required style="width:100%;min-height:44px;border:1px solid #2a3a4a;border-radius:8px;background:#0d1118;color:#e8edf5;padding:0 12px"></div>
      <div style="display:flex;align-items:center;gap:12px;padding-top:8px">
        <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer"><input type="checkbox" name="price_approved" value="1" {{ $bundle->price_approved ? 'checked' : '' }}> Approve & Publish Price</label>
        <button type="submit" class="nb-btn-primary">Save Bundle Price</button>
      </div>
    </form>
    @if(!$bundle->price_approved)
    <p style="color:#d4a860;font-size:13px;margin-top:12px">⚠ Price not approved. Bundle shows "Request a Quote" on the public site.</p>
    @endif
  </div>
  @endforeach
</div>
@endsection
