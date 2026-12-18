@extends('layouts.customer')

@section('title', 'Order ' . $order->order_number)

@section('content')
<div class="bg-white rounded-4 border p-4" x-data="orderTracker('{{ route('customer.order.status', $order->tracking_token) }}', '{{ $order->status }}')" x-init="startPolling()">
    @if(session('order_just_placed'))
        <div class="alert alert-success">
            <i class="bi bi-check-circle-fill me-1"></i> Your order has been received! Keep this page open to track preparation.
        </div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 border-bottom pb-3 mb-3">
        <div>
            <div class="text-muted small">Order Number</div>
            <h1 class="h3 fw-bold mb-1">{{ $order->order_number }}</h1>
            <div class="small text-muted">
                Table: <strong>{{ $order->table_number_snapshot }}</strong> ·
                {{ $order->created_at->format('M d, Y h:i A') }}
            </div>
        </div>
        <div class="text-end">
            <span class="badge rounded-pill px-3 py-2 fs-6 text-bg-dark" x-text="statusLabel">
                {{ \App\Models\Order::STATUSES[$order->status] ?? ucfirst($order->status) }}
            </span>
            <div class="small text-muted mt-1">Payment: <strong>{{ strtoupper($order->payment?->status ?? 'UNPAID') }}</strong></div>
        </div>
    </div>

    @if($order->allergy_notes)
        <div class="alert alert-warning py-2 px-3 small mb-3">
            <strong>Allergy Note:</strong> {{ $order->allergy_notes }}
        </div>
    @endif

    <h2 class="h6 fw-bold mb-2">Order Summary</h2>
    <ul class="list-group list-group-flush mb-3">
        @foreach($order->items as $item)
            <li class="list-group-item px-0 d-flex justify-content-between">
                <div>
                    <div class="fw-semibold">{{ $item->quantity }}x {{ $item->product_name_snapshot }}
                        @if($item->variant_name_snapshot)
                            <span class="text-muted fw-normal">({{ $item->variant_name_snapshot }})</span>
                        @endif
                    </div>
                    @if($item->modifiers->isNotEmpty())
                        <div class="small text-muted">
                            {{ $item->modifiers->map(fn($m) => $m->group_name_snapshot . ': ' . $m->option_name_snapshot)->implode(' · ') }}
                        </div>
                    @endif
                    @if(!empty($item->removed_ingredients_snapshot))
                        <div class="small text-danger">No {{ implode(', ', $item->removed_ingredients_snapshot) }}</div>
                    @endif
                </div>
                <div class="fw-semibold">{{ $currency }}{{ number_format((float)$item->line_total, 2) }}</div>
            </li>
        @endforeach
    </ul>

    <div class="border-top pt-2">
        <div class="d-flex justify-content-between small text-muted mb-1">
            <span>Subtotal</span>
            <span>{{ $currency }}{{ number_format((float)$order->subtotal, 2) }}</span>
        </div>
        @if((float)$order->additional_charges > 0)
            <div class="d-flex justify-content-between small text-muted mb-1">
                <span>Additional Charges</span>
                <span>{{ $currency }}{{ number_format((float)$order->additional_charges, 2) }}</span>
            </div>
        @endif
        <div class="d-flex justify-content-between fw-bold fs-5 pt-1">
            <span>Total</span>
            <span>{{ $currency }}{{ number_format((float)$order->total_amount, 2) }}</span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function orderTracker(url, initialStatus) {
    return {
        status: initialStatus,
        statusLabel: @json(\App\Models\Order::STATUSES[$order->status] ?? ucfirst($order->status)),
        startPolling() {
            if (['completed', 'cancelled'].includes(this.status)) return;
            const timer = setInterval(async () => {
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                this.status = data.status;
                this.statusLabel = data.status_label;
                if (['completed', 'cancelled'].includes(this.status)) clearInterval(timer);
            }, 8000);
        }
    };
}
</script>
@endpush
