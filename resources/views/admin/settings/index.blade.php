@extends('layouts.admin')

@section('title', 'Shop Settings — Roast & Bean POS')
@section('page_title', 'Settings')

@section('content')
<div class="card border rounded-4 p-4" style="max-width: 680px;">
    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf
        @method('PUT')
        <div class="mb-3">
            <label class="form-label small fw-semibold">Shop Name</label>
            <input type="text" name="shop_name" value="{{ old('shop_name', $settings['shop_name']) }}" class="form-control" required maxlength="120">
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Tagline</label>
            <input type="text" name="shop_tagline" value="{{ old('shop_tagline', $settings['shop_tagline']) }}" class="form-control" maxlength="255">
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-7">
                <label class="form-label small fw-semibold">Shop Address</label>
                <input type="text" name="shop_address" value="{{ old('shop_address', $settings['shop_address']) }}" class="form-control" maxlength="255">
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Contact Phone</label>
                <input type="text" name="shop_phone" value="{{ old('shop_phone', $settings['shop_phone']) }}" class="form-control" maxlength="60">
            </div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Currency Symbol</label>
                <input type="text" name="currency_symbol" value="{{ old('currency_symbol', $settings['currency_symbol']) }}" class="form-control" required maxlength="8">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Service Charge (%)</label>
                <input type="number" step="0.01" min="0" max="50" name="service_charge_percent"
                       value="{{ old('service_charge_percent', $settings['service_charge_percent']) }}" class="form-control" required>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Thermal Receipt Footer</label>
            <input type="text" name="receipt_footer" value="{{ old('receipt_footer', $settings['receipt_footer']) }}" class="form-control" maxlength="255">
        </div>
        <button type="submit" class="btn btn-coffee rounded-pill px-4">Save Settings</button>
    </form>
</div>
@endsection
