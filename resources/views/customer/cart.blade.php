@extends('layouts.customer')

@section('title', 'Your Cart — ' . $shopName)

@section('content')
<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h4 fw-bold mb-0">Your Order</h1>
    <a href="{{ route('customer.menu') }}" class="btn btn-sm btn-outline-secondary rounded-pill">
        <i class="bi bi-arrow-left me-1"></i> Back to Menu
    </a>
</div>

@if(empty($cart['items']))
    <div class="bg-white rounded-4 border p-5 text-center">
        <i class="bi bi-bag fs-1 text-muted"></i>
        <p class="mt-2 text-muted">Your cart is empty.</p>
        <a href="{{ route('customer.menu') }}" class="btn btn-coffee rounded-pill px-4">Browse Menu</a>
    </div>
@else
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="d-flex flex-column gap-2">
                @foreach($cart['items'] as $item)
                    <div class="bg-white rounded-4 border p-3 d-flex gap-3 align-items-start">
                        @if($item['product']->image_path)
                            <img src="{{ asset('storage/' . $item['product']->image_path) }}" alt="{{ $item['product']->name }}"
                                 class="rounded-3" style="width:72px;height:72px;object-fit:cover;">
                        @endif
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-bold">{{ $item['product']->name }}</div>
                                    @if($item['variant'])
                                        <div class="small text-muted">Size: {{ $item['variant']->name }}</div>
                                    @endif
                                </div>
                                <div class="fw-bold">{{ $currency }}{{ number_format($item['line_total'], 2) }}</div>
                            </div>

                            @if($item['modifiers']->isNotEmpty())
                                <div class="small text-muted mt-1">
                                    {{ $item['modifiers']->map(fn($m) => $m->group->name . ': ' . $m->name)->implode(' · ') }}
                                </div>
                            @endif

                            @if(!empty($item['removed_ingredient_names']))
                                <div class="small text-danger mt-1">
                                    Removed: {{ implode(', ', $item['removed_ingredient_names']) }}
                                </div>
                            @endif

                            @if(!empty($item['notes']))
                                <div class="small fst-italic text-muted mt-1">Note: "{{ $item['notes'] }}"</div>
                            @endif

                            <div class="d-flex align-items-center gap-2 mt-2">
                                <form method="POST" action="{{ route('customer.cart.update', $item['cart_key']) }}" class="d-flex align-items-center gap-1">
                                    @csrf
                                    @method('PATCH')
                                    <input type="number" name="quantity" value="{{ $item['quantity'] }}" min="1" max="50"
                                           class="form-control form-control-sm text-center" style="width:68px;">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">Update</button>
                                </form>
                                <form method="POST" action="{{ route('customer.cart.remove', $item['cart_key']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="col-lg-5">
            <div class="bg-white rounded-4 border p-3">
                <h2 class="h6 fw-bold mb-3">Checkout Details</h2>

                @if(!empty($tableLabel))
                    <div class="alert alert-light border py-2 px-3 small mb-3">
                        <i class="bi bi-qr-code me-1"></i> Ordering for: <strong>{{ $tableLabel }}</strong>
                    </div>
                @endif

                <form method="POST" action="{{ route('customer.checkout.store') }}">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Name (Optional)</label>
                        <input type="text" name="customer_name" class="form-control form-control-sm" maxlength="100" placeholder="For order callout">
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-danger">
                            <i class="bi bi-exclamation-triangle me-1"></i>Allergy Instructions
                        </label>
                        <textarea name="allergy_notes" class="form-control form-control-sm" rows="2" maxlength="500"
                                  placeholder="e.g., Severe peanut allergy, dairy intolerance"></textarea>
                        <div class="form-text small">Note: Removing an ingredient does not guarantee an allergen-free product due to possible cross-contact.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Special Instructions (Optional)</label>
                        <textarea name="special_instructions" class="form-control form-control-sm" rows="2" maxlength="500"
                                  placeholder="Separate cup carrier, extra napkins..."></textarea>
                    </div>

                    <div class="border-top pt-2 mb-3 small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Subtotal</span>
                            <span>{{ $currency }}{{ number_format($cart['subtotal'], 2) }}</span>
                        </div>
                        @if($cart['additional_charges'] > 0)
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Service Charge</span>
                                <span>{{ $currency }}{{ number_format($cart['additional_charges'], 2) }}</span>
                            </div>
                        @endif
                        <div class="d-flex justify-content-between fw-bold fs-5 pt-1 border-top">
                            <span>Total</span>
                            <span>{{ $currency }}{{ number_format($cart['total_amount'], 2) }}</span>
                        </div>
                        <div class="text-muted small mt-1">Payment Status: <strong>UNPAID</strong> (Pay at counter)</div>
                    </div>

                    <button type="submit" class="btn btn-coffee w-100 rounded-pill py-2 fw-semibold">
                        Place Order
                    </button>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection
