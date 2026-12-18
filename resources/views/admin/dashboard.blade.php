@extends('layouts.admin')

@section('title', 'Dashboard — Roast & Bean POS')
@section('page_title', 'Dashboard')

@section('content')
<div class="alert alert-light border d-flex align-items-center justify-content-between py-2 px-3 mb-3 small">
    <span>
        <i class="bi bi-info-circle me-1"></i>
        <strong>Order Value vs. Collected Revenue:</strong> Payment processing is disabled in this phase. Order values represent unpaid orders placed; collected revenue is <strong>{{ $currency }}{{ number_format($collectedRevenue, 2) }}</strong>.
    </span>
    <span class="badge text-bg-secondary">Unpaid Mode</span>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border rounded-4 p-3 h-100">
            <div class="text-muted small">Today's Orders</div>
            <div class="fs-3 fw-bold">{{ $todayOrdersCount }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border rounded-4 p-3 h-100">
            <div class="text-muted small">Today's Order Value (Unpaid)</div>
            <div class="fs-3 fw-bold">{{ $currency }}{{ number_format($todayOrderValue, 2) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border rounded-4 p-3 h-100">
            <div class="text-muted small">Average Order Value</div>
            <div class="fs-3 fw-bold">{{ $currency }}{{ number_format($avgOrderValue, 2) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border rounded-4 p-3 h-100">
            <div class="text-muted small">Low Stock Ingredients</div>
            <div class="fs-3 fw-bold {{ $lowStockIngredients->isNotEmpty() ? 'text-danger' : 'text-success' }}">
                {{ $lowStockIngredients->count() }}
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="card border rounded-4 p-3">
            <div class="text-muted small">Pending Orders</div>
            <div class="fs-4 fw-bold text-warning">{{ $pendingCount }}</div>
        </div>
    </div>
    <div class="col-4">
        <div class="card border rounded-4 p-3">
            <div class="text-muted small">Preparing</div>
            <div class="fs-4 fw-bold text-primary">{{ $preparingCount }}</div>
        </div>
    </div>
    <div class="col-4">
        <div class="card border rounded-4 p-3">
            <div class="text-muted small">Completed Today</div>
            <div class="fs-4 fw-bold text-success">{{ $completedTodayCount }}</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card border rounded-4 p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Daily Order Value Trend (7 Days)</h2>
                <div class="small text-muted">
                    Week: <strong>{{ $currency }}{{ number_format($weeklyOrderValue, 2) }}</strong> ·
                    Month: <strong>{{ $currency }}{{ number_format($monthlyOrderValue, 2) }}</strong>
                </div>
            </div>
            @php $maxTrend = max(1, $dailyTrend->max('value')); @endphp
            <div class="d-flex align-items-end gap-2" style="height: 160px;">
                @foreach($dailyTrend as $day)
                    @php $pct = round(($day['value'] / $maxTrend) * 100); @endphp
                    <div class="flex-fill d-flex flex-column align-items-center h-100 justify-content-end">
                        <div class="small text-muted mb-1" style="font-size:.7rem;">{{ $day['value'] > 0 ? $currency . number_format($day['value'], 0) : '' }}</div>
                        <div class="w-100 rounded-top" style="height: {{ max(4, $pct) }}%; background: var(--coffee-accent);"></div>
                        <div class="small text-muted mt-1" style="font-size:.72rem;">{{ $day['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border rounded-4 p-3 h-100">
            <h2 class="h6 fw-bold mb-3">Sales by Category &amp; Busiest Hours</h2>
            @forelse($salesByCategory as $cat)
                <div class="d-flex justify-content-between small mb-1">
                    <span>{{ $cat->category_name }}</span>
                    <strong>{{ $currency }}{{ number_format((float)$cat->total, 2) }}</strong>
                </div>
            @empty
                <p class="text-muted small mb-2">No order data yet.</p>
            @endforelse

            <hr class="my-2">
            <div class="small fw-semibold mb-1">Busiest Hours</div>
            <div class="d-flex flex-wrap gap-1">
                @forelse($busiestHours as $h)
                    <span class="badge text-bg-light border">{{ $h['hour'] }} ({{ $h['count'] }})</span>
                @empty
                    <span class="text-muted small">No hourly data yet.</span>
                @endforelse
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border rounded-4 p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-bold mb-0">Recent Orders</h2>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Table</th>
                            <th>Status</th>
                            <th class="text-end">Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentOrders as $order)
                            <tr>
                                <td class="fw-semibold">{{ $order->order_number }}</td>
                                <td>{{ $order->table_number_snapshot }}</td>
                                <td><span class="badge text-bg-secondary">{{ \App\Models\Order::STATUSES[$order->status] ?? $order->status }}</span></td>
                                <td class="text-end">{{ $currency }}{{ number_format((float)$order->total_amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">No orders yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border rounded-4 p-3 mb-3">
            <h2 class="h6 fw-bold mb-2">Top-Selling Products</h2>
            @forelse($topProducts as $tp)
                <div class="d-flex justify-content-between small py-1 border-bottom">
                    <span>{{ $tp->product_name_snapshot }}</span>
                    <span><strong>{{ $tp->qty }}</strong> sold · {{ $currency }}{{ number_format((float)$tp->total, 2) }}</span>
                </div>
            @empty
                <p class="text-muted small mb-0">No products sold yet.</p>
            @endforelse
        </div>

        <div class="card border rounded-4 p-3">
            <h2 class="h6 fw-bold mb-2">Inventory Alerts</h2>
            @forelse($lowStockIngredients as $ing)
                <div class="d-flex justify-content-between small py-1 text-danger">
                    <span>{{ $ing->name }}</span>
                    <strong>{{ $ing->current_stock }} {{ $ing->unit }} (min {{ $ing->minimum_stock }})</strong>
                </div>
            @empty
                <p class="text-success small mb-0"><i class="bi bi-check-circle me-1"></i>All ingredients above minimum stock.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
