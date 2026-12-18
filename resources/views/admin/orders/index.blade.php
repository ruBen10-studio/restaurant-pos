@extends('layouts.admin')

@section('title', 'Orders — Roast & Bean POS')
@section('page_title', 'Orders')

@section('content')
<div x-data="orderMonitor({{ $latestOrderId }}, '{{ route('admin.orders.poll') }}')" x-init="start()">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap gap-1">
            <a href="{{ route('admin.orders.index') }}" class="btn btn-sm {{ $activeStatus === '' ? 'btn-coffee' : 'btn-outline-secondary' }}">All</a>
            @foreach(\App\Models\Order::STATUSES as $key => $label)
                <a href="{{ route('admin.orders.index', ['status' => $key]) }}"
                   class="btn btn-sm {{ $activeStatus === $key ? 'btn-coffee' : 'btn-outline-secondary' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-sm" :class="soundEnabled ? 'btn-success' : 'btn-outline-secondary'" @click="soundEnabled = !soundEnabled">
                <i class="bi" :class="soundEnabled ? 'bi-volume-up-fill' : 'bi-volume-mute'"></i>
                <span x-text="soundEnabled ? 'Sound On' : 'Sound Off'"></span>
            </button>
            <span x-show="newOrderAlert" class="badge text-bg-danger p-2">
                New order received! <a href="{{ route('admin.orders.index') }}" class="text-white ms-1">Refresh</a>
            </span>
        </div>
    </div>

    <form method="GET" class="mb-3 d-flex gap-2" style="max-width: 420px;">
        @if($activeStatus)<input type="hidden" name="status" value="{{ $activeStatus }}">@endif
        <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search order #, table, or customer...">
        <button class="btn btn-sm btn-outline-secondary" type="submit">Search</button>
    </form>

    <div class="d-flex flex-column gap-3">
        @forelse($orders as $order)
            <div class="card border rounded-4 p-3">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 border-bottom pb-2 mb-2">
                    <div>
                        <span class="fw-bold fs-5">{{ $order->order_number }}</span>
                        <span class="badge text-bg-light border ms-2">{{ $order->table_number_snapshot }}</span>
                        @if($order->customer_name)
                            <span class="text-muted small ms-2">Customer: {{ $order->customer_name }}</span>
                        @endif
                        <div class="small text-muted">{{ $order->created_at->format('M d, Y h:i A') }}</div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge text-bg-secondary">{{ \App\Models\Order::STATUSES[$order->status] ?? $order->status }}</span>
                        <span class="badge text-bg-warning">UNPAID</span>
                        <a href="{{ route('admin.orders.receipt', ['order' => $order->id, 'width' => '80']) }}" target="_blank" class="btn btn-sm btn-outline-dark">
                            <i class="bi bi-printer me-1"></i>Print Order
                        </a>
                    </div>
                </div>

                @if($order->allergy_notes)
                    <div class="alert alert-danger py-2 px-3 small fw-semibold mb-2">
                        <i class="bi bi-exclamation-octagon-fill me-1"></i>ALLERGY WARNING: {{ $order->allergy_notes }}
                    </div>
                @endif

                @if($order->special_instructions)
                    <div class="alert alert-light border py-1 px-3 small mb-2">
                        <strong>Instructions:</strong> {{ $order->special_instructions }}
                    </div>
                @endif

                <div class="row g-2 mb-2">
                    @foreach($order->items as $item)
                        <div class="col-md-6">
                            <div class="d-flex gap-2 align-items-start p-2 rounded-3 bg-light">
                                @if($item->product?->image_path)
                                    <img src="{{ asset('storage/' . $item->product->image_path) }}" alt="" class="rounded" style="width:48px;height:48px;object-fit:cover;">
                                @endif
                                <div class="small flex-grow-1">
                                    <div class="fw-bold">{{ $item->quantity }}x {{ $item->product_name_snapshot }}
                                        @if($item->variant_name_snapshot) ({{ $item->variant_name_snapshot }}) @endif
                                    </div>
                                    @if($item->modifiers->isNotEmpty())
                                        <div class="text-muted">{{ $item->modifiers->map(fn($m) => $m->option_name_snapshot)->implode(', ') }}</div>
                                    @endif
                                    @if(!empty($item->removed_ingredients_snapshot))
                                        <div class="text-danger">No {{ implode(', ', $item->removed_ingredients_snapshot) }}</div>
                                    @endif
                                    @if($item->special_notes)
                                        <div class="fst-italic text-muted">"{{ $item->special_notes }}"</div>
                                    @endif
                                </div>
                                <div class="fw-semibold small">{{ $currency }}{{ number_format((float)$item->line_total, 2) }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center pt-2 border-top gap-2">
                    <div class="fw-bold">Total: {{ $currency }}{{ number_format((float)$order->total_amount, 2) }}</div>
                    @if(auth()->user()->hasPermission('orders.update'))
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="d-flex gap-1 flex-wrap">
                            @csrf
                            @method('PATCH')
                            @foreach(\App\Models\Order::STATUSES as $key => $label)
                                <button type="submit" name="status" value="{{ $key }}"
                                        class="btn btn-sm {{ $order->status === $key ? 'btn-coffee' : 'btn-outline-secondary' }}">
                                    {{ $label }}
                                </button>
                            @endforeach
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="card border rounded-4 p-5 text-center text-muted">No orders found.</div>
        @endforelse
    </div>

    <div class="mt-3">{{ $orders->links() }}</div>
</div>
@endsection

@push('scripts')
<script>
function orderMonitor(initialLatestId, pollUrl) {
    return {
        latestId: initialLatestId,
        soundEnabled: false,
        newOrderAlert: false,
        start() {
            setInterval(async () => {
                const res = await fetch(pollUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                if (data.latest_order_id > this.latestId) {
                    this.latestId = data.latest_order_id;
                    this.newOrderAlert = true;
                    if (this.soundEnabled) {
                        try {
                            const ctx = new (window.AudioContext || window.webkitAudioContext)();
                            const osc = ctx.createOscillator();
                            osc.frequency.value = 880;
                            osc.connect(ctx.destination);
                            osc.start();
                            osc.stop(ctx.currentTime + 0.15);
                        } catch (e) {}
                    }
                }
            }, 8000);
        }
    };
}
</script>
@endpush
