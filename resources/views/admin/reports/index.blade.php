@extends('layouts.admin')

@section('title', 'Reports & Analytics — Roast & Bean POS')
@section('page_title', 'Reports & Analytics')

@section('content')
<div class="card border rounded-4 p-3 mb-3 no-print">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Period</label>
            <select name="period" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="daily" @selected($period === 'daily')>Daily (Today)</option>
                <option value="weekly" @selected($period === 'weekly')>Weekly (This Week)</option>
                <option value="monthly" @selected($period === 'monthly')>Monthly (This Month)</option>
                <option value="custom" @selected($period === 'custom')>Custom Date Range</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Start Date</label>
            <input type="date" name="start_date" value="{{ $startDate }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">End Date</label>
            <input type="date" name="end_date" value="{{ $endDate }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-coffee flex-fill">Apply</button>
            <a href="{{ route('admin.reports.export', ['period' => $period, 'start_date' => $startDate, 'end_date' => $endDate]) }}"
               class="btn btn-sm btn-outline-success">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i>CSV
            </a>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-dark">
                <i class="bi bi-printer"></i>
            </button>
        </div>
    </form>
</div>

<div class="mb-3 small text-muted">
    Showing data from <strong>{{ $startDate }}</strong> to <strong>{{ $endDate }}</strong>.
    <em>Profit is intentionally omitted until payment collection and ingredient costing are enabled.</em>
</div>

<!-- 1 & 2: Order Value Report (Pending vs Completed vs Collected) -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border rounded-4 p-3 h-100">
            <div class="small text-muted">Pending / In-Progress Order Value</div>
            <div class="fs-4 fw-bold text-warning">{{ $currency }}{{ number_format($pendingOrderValue, 2) }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border rounded-4 p-3 h-100">
            <div class="small text-muted">Completed Order Value (Unpaid)</div>
            <div class="fs-4 fw-bold text-primary">{{ $currency }}{{ number_format($completedOrderValue, 2) }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border rounded-4 p-3 h-100">
            <div class="small text-muted">Collected Payments</div>
            <div class="fs-4 fw-bold text-success">{{ $currency }}{{ number_format($collectedPayments, 2) }}</div>
        </div>
    </div>
</div>

<!-- 1: Order Summary by Status -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card border rounded-4 p-3 h-100">
            <h2 class="h6 fw-bold mb-2">1. Order Summary by Status</h2>
            <table class="table table-sm mb-0">
                <thead><tr><th>Status</th><th class="text-end">Orders</th><th class="text-end">Order Value</th></tr></thead>
                <tbody>
                    @foreach(\App\Models\Order::STATUSES as $key => $label)
                        @php $row = $statusCounts->get($key); @endphp
                        <tr>
                            <td>{{ $label }}</td>
                            <td class="text-end">{{ $row->count ?? 0 }}</td>
                            <td class="text-end">{{ $currency }}{{ number_format((float)($row->value ?? 0), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4 & 5: Category Performance & Best-Selling Products -->
    <div class="col-lg-6">
        <div class="card border rounded-4 p-3 h-100">
            <h2 class="h6 fw-bold mb-2">2. Category Performance</h2>
            <table class="table table-sm mb-3">
                <thead><tr><th>Category</th><th class="text-end">Qty</th><th class="text-end">Order Value</th></tr></thead>
                <tbody>
                    @forelse($categoryPerformance as $cat)
                        <tr>
                            <td>{{ $cat->category_name }}</td>
                            <td class="text-end">{{ $cat->qty }}</td>
                            <td class="text-end">{{ $currency }}{{ number_format((float)$cat->total, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-muted text-center">No sales in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <h3 class="h6 fw-bold mb-2">3. Best-Selling Products</h3>
            @forelse($bestSelling as $bp)
                <div class="d-flex justify-content-between small py-1 border-bottom">
                    <span>{{ $bp->product_name_snapshot }}</span>
                    <strong>{{ $bp->qty }} sold ({{ $currency }}{{ number_format((float)$bp->total, 2) }})</strong>
                </div>
            @empty
                <p class="text-muted small mb-0">No product sales in this period.</p>
            @endforelse
        </div>
    </div>
</div>

<!-- 3 & 6: Full Product Performance & Ingredient Consumption -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card border rounded-4 p-3 h-100">
            <h2 class="h6 fw-bold mb-2">4. Product Performance</h2>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Product</th><th class="text-end">Qty</th><th class="text-end">Value</th></tr></thead>
                    <tbody>
                        @forelse($productPerformance as $pp)
                            <tr>
                                <td>{{ $pp->product_name_snapshot }}</td>
                                <td class="text-end">{{ $pp->qty }}</td>
                                <td class="text-end">{{ $currency }}{{ number_format((float)$pp->total, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-muted text-center">No products sold.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border rounded-4 p-3 h-100">
            <h2 class="h6 fw-bold mb-2">5. Ingredient Consumption</h2>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Ingredient</th><th class="text-end">Consumed</th></tr></thead>
                    <tbody>
                        @forelse($ingredientConsumption as $ic)
                            <tr>
                                <td>{{ $ic->name }}</td>
                                <td class="text-end">{{ number_format((float)$ic->consumed_qty, 1) }} {{ $ic->unit }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-muted text-center">No consumed ingredients in period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- 7, 8 & 9: Inventory Movement, Low Stock & Cancelled Orders -->
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card border rounded-4 p-3 h-100">
            <h2 class="h6 fw-bold mb-2">6. Inventory Movement</h2>
            <table class="table table-sm mb-0">
                <thead><tr><th>Type</th><th class="text-end">Count</th><th class="text-end">Net</th></tr></thead>
                <tbody>
                    @forelse($inventoryMovements as $m)
                        <tr>
                            <td>{{ ucfirst($m->type) }}</td>
                            <td class="text-end">{{ $m->tx_count }}</td>
                            <td class="text-end">{{ number_format((float)$m->net_change, 1) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-muted text-center">No movements.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border rounded-4 p-3 h-100">
            <h2 class="h6 fw-bold mb-2">7. Low Stock Report</h2>
            @forelse($lowStockIngredients as $ing)
                <div class="d-flex justify-content-between small text-danger py-1 border-bottom">
                    <span>{{ $ing->name }}</span>
                    <strong>{{ number_format((float)$ing->current_stock, 1) }} / {{ number_format((float)$ing->minimum_stock, 1) }} {{ $ing->unit }}</strong>
                </div>
            @empty
                <p class="text-success small mb-0">No low-stock ingredients.</p>
            @endforelse
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border rounded-4 p-3 h-100">
            <h2 class="h6 fw-bold mb-2">8. Cancelled Orders ({{ $cancelledOrders->count() }})</h2>
            @forelse($cancelledOrders as $co)
                <div class="d-flex justify-content-between small py-1 border-bottom">
                    <span>{{ $co->order_number }} ({{ $co->table_number_snapshot }})</span>
                    <span>{{ $currency }}{{ number_format((float)$co->total_amount, 2) }}</span>
                </div>
            @empty
                <p class="text-muted small mb-0">No cancelled orders in range.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
