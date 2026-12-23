@extends('layouts.admin')

@section('title', 'Inventory — Roast & Bean POS')
@section('page_title', 'Inventory & Stock Movements')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card border rounded-4 p-3 h-100">
            <h2 class="h6 fw-bold mb-3">Record Stock Movement</h2>
            <form method="POST" action="{{ route('admin.inventory.adjust') }}" x-data="{ type: 'received' }">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Ingredient</label>
                    <select name="ingredient_id" class="form-select form-select-sm" required>
                        @foreach($ingredients as $ing)
                            <option value="{{ $ing->id }}">{{ $ing->name }} (Avail: {{ number_format($ing->available_stock, 1) }} {{ $ing->unit }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Movement Type</label>
                        <select name="type" x-model="type" class="form-select form-select-sm" required>
                            <option value="received">Stock Received (+)</option>
                            <option value="adjustment">Adjustment (+/-)</option>
                            <option value="spoilage">Spoilage (-)</option>
                            <option value="wastage">Wastage (-)</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Quantity</label>
                        <input type="number" step="0.001" min="0.001" name="quantity" class="form-control form-control-sm" required>
                    </div>
                </div>
                <div class="mb-2" x-show="type === 'adjustment'">
                    <label class="form-label small fw-semibold">Adjustment Direction</label>
                    <select name="direction" class="form-select form-select-sm">
                        <option value="add">Add (+)</option>
                        <option value="subtract">Subtract (-)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Notes</label>
                    <input type="text" name="notes" class="form-control form-control-sm" maxlength="255" placeholder="Delivery invoice #, reason...">
                </div>
                <button type="submit" class="btn btn-coffee btn-sm w-100 rounded-pill">Record Movement</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border rounded-4 p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-bold mb-0">Stock Overview</h2>
                <span class="badge {{ $lowStockCount > 0 ? 'text-bg-danger' : 'text-bg-success' }}">
                    {{ $lowStockCount }} Low Stock
                </span>
            </div>
            <div class="table-responsive" style="max-height: 310px;">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Ingredient</th>
                            <th class="text-end">Current</th>
                            <th class="text-end">Reserved</th>
                            <th class="text-end">Available</th>
                            <th class="text-end">Min</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ingredients as $ing)
                            <tr class="{{ $ing->isLowStock() ? 'table-danger' : '' }}">
                                <td class="fw-semibold">{{ $ing->name }}</td>
                                <td class="text-end">{{ number_format((float)$ing->current_stock, 1) }} {{ $ing->unit }}</td>
                                <td class="text-end text-muted">{{ number_format((float)$ing->reserved_stock, 1) }}</td>
                                <td class="text-end fw-bold">{{ number_format($ing->available_stock, 1) }}</td>
                                <td class="text-end text-muted">{{ number_format((float)$ing->minimum_stock, 1) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card border rounded-4 p-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h6 fw-bold mb-0">Inventory History</h2>
        <form method="GET" class="d-flex gap-2">
            <select name="type" class="form-select form-select-sm">
                <option value="">All Types</option>
                @foreach(['received', 'reserved', 'consumed', 'released', 'adjustment', 'spoilage', 'wastage'] as $t)
                    <option value="{{ $t }}" @selected($activeType === $t)>{{ ucfirst($t) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Ingredient</th>
                    <th>Type</th>
                    <th class="text-end">Change</th>
                    <th class="text-end">Balance</th>
                    <th>Staff / Order</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $tx)
                    <tr>
                        <td class="small text-muted">{{ $tx->created_at->format('M d H:i') }}</td>
                        <td class="fw-semibold">{{ $tx->ingredient?->name }}</td>
                        <td><span class="badge text-bg-light border">{{ ucfirst($tx->type) }}</span></td>
                        <td class="text-end {{ (float)$tx->quantity_change >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ (float)$tx->quantity_change >= 0 ? '+' : '' }}{{ number_format((float)$tx->quantity_change, 1) }} {{ $tx->ingredient?->unit }}
                        </td>
                        <td class="text-end">{{ number_format((float)$tx->balance_after, 1) }}</td>
                        <td class="small">{{ $tx->order?->order_number ?? $tx->user?->name ?? 'System' }}</td>
                        <td class="small text-muted">{{ $tx->notes }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-3">No inventory movements yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-2">{{ $transactions->links() }}</div>
</div>
@endsection
