@extends('layouts.admin')

@section('title', 'Kitchen Display — Roast & Bean POS')
@section('page_title', 'Kitchen Display System (KDS)')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <span class="text-muted small">Auto-refreshes every 10 seconds · Active queue: <strong>{{ $orders->count() }}</strong></span>
    <a href="{{ route('admin.kds.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-clockwise me-1"></i>Refresh Now</a>
</div>

<div class="row g-3">
    @forelse($orders as $order)
        @php
            $badgeClass = match($order->status) {
                'pending' => 'border-warning',
                'confirmed' => 'border-info',
                'preparing' => 'border-primary',
                'ready' => 'border-success',
                default => 'border-secondary',
            };
        @endphp
        <div class="col-md-6 col-xl-4">
            <div class="card border-2 {{ $badgeClass }} rounded-4 h-100 p-3">
                <div class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-2">
                    <div>
                        <div class="fw-bold fs-5">{{ $order->order_number }}</div>
                        <div class="small text-muted">{{ $order->table_number_snapshot }} · {{ $order->created_at->diffForHumans() }}</div>
                    </div>
                    <span class="badge text-bg-dark">{{ \App\Models\Order::STATUSES[$order->status] ?? $order->status }}</span>
                </div>

                @if($order->allergy_notes)
                    <div class="alert alert-danger py-2 px-2 small fw-bold mb-2">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>ALLERGY: {{ $order->allergy_notes }}
                    </div>
                @endif

                <ul class="list-unstyled flex-grow-1 mb-3">
                    @foreach($order->items as $item)
                        <li class="mb-2 pb-2 border-bottom">
                            <div class="fw-bold">{{ $item->quantity }}x {{ $item->product_name_snapshot }}
                                @if($item->variant_name_snapshot) <span class="fw-normal">({{ $item->variant_name_snapshot }})</span> @endif
                            </div>
                            @if($item->modifiers->isNotEmpty())
                                <div class="small text-muted">{{ $item->modifiers->map(fn($m) => $m->option_name_snapshot)->implode(' · ') }}</div>
                            @endif
                            @if(!empty($item->removed_ingredients_snapshot))
                                <div class="small text-danger fw-semibold">NO {{ strtoupper(implode(', ', $item->removed_ingredients_snapshot)) }}</div>
                            @endif
                            @if($item->special_notes)
                                <div class="small fst-italic">"{{ $item->special_notes }}"</div>
                            @endif
                        </li>
                    @endforeach
                </ul>

                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="d-flex gap-2">
                    @csrf
                    @method('PATCH')
                    <button type="submit" name="status" value="preparing" class="btn btn-sm btn-outline-primary flex-fill" @disabled($order->status === 'preparing')>Preparing</button>
                    <button type="submit" name="status" value="ready" class="btn btn-sm btn-outline-success flex-fill" @disabled($order->status === 'ready')>Ready</button>
                    <button type="submit" name="status" value="completed" class="btn btn-sm btn-coffee flex-fill">Complete</button>
                </form>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card border rounded-4 p-5 text-center text-muted">
                <i class="bi bi-check2-circle fs-1"></i>
                <p class="mt-2 mb-0">Kitchen queue is clear.</p>
            </div>
        </div>
    @endforelse
</div>
@endsection

@push('scripts')
<script>
    setTimeout(() => window.location.reload(), 10000);
</script>
@endpush
