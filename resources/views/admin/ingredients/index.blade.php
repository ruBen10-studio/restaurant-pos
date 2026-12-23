@extends('layouts.admin')

@section('title', 'Ingredients — Roast & Bean POS')
@section('page_title', 'Ingredients')

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card border rounded-4 p-3">
            <h2 class="h6 fw-bold mb-3">Add Ingredient</h2>
            <form method="POST" action="{{ route('admin.ingredients.store') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Name</label>
                    <input type="text" name="name" class="form-control form-control-sm" required maxlength="120" placeholder="e.g., Almond Milk">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Unit</label>
                        <select name="unit" class="form-select form-select-sm" required>
                            <option value="g">g</option>
                            <option value="ml">ml</option>
                            <option value="pcs">pcs</option>
                        </select>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Initial Stock</label>
                        <input type="number" step="0.001" min="0" name="current_stock" value="0" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Min Stock</label>
                        <input type="number" step="0.001" min="0" name="minimum_stock" value="100" class="form-control form-control-sm" required>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Cost / Unit ({{ $currency }})</label>
                        <input type="number" step="0.0001" min="0" name="cost_per_unit" value="0" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Supplier</label>
                        <input type="text" name="supplier_name" class="form-control form-control-sm" maxlength="140">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Allergens</label>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($allergens as $alg)
                            <label class="small"><input type="checkbox" name="allergen_ids[]" value="{{ $alg->id }}"> {{ $alg->name }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="is_available" value="1" id="ingAvail" checked>
                    <label class="form-check-label small" for="ingAvail">Available for recipes</label>
                </div>
                <button type="submit" class="btn btn-coffee btn-sm w-100 rounded-pill">Create Ingredient</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border rounded-4 p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h6 fw-bold mb-0">Ingredients ({{ $ingredients->count() }})</h2>
                <form method="GET" class="d-flex gap-2 align-items-center">
                    <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search...">
                    <label class="small text-nowrap"><input type="checkbox" name="low" value="1" @checked($lowOnly)> Low stock</label>
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Ingredient</th>
                            <th class="text-end">Current</th>
                            <th class="text-end">Reserved</th>
                            <th class="text-end">Available</th>
                            <th class="text-end">Min</th>
                            <th>Allergens</th>
                            <th class="text-end">Save</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ingredients as $ing)
                            <tr class="{{ $ing->isLowStock() ? 'table-danger' : '' }}">
                                <td>
                                    <form id="ing-{{ $ing->id }}" method="POST" action="{{ route('admin.ingredients.update', $ing) }}">
                                        @csrf
                                        @method('PUT')
                                    </form>
                                    <input form="ing-{{ $ing->id }}" type="text" name="name" value="{{ $ing->name }}" class="form-control form-control-sm fw-semibold mb-1" required>
                                    <div class="d-flex gap-1">
                                        <select form="ing-{{ $ing->id }}" name="unit" class="form-select form-select-sm" style="width:70px;">
                                            <option value="g" @selected($ing->unit === 'g')>g</option>
                                            <option value="ml" @selected($ing->unit === 'ml')>ml</option>
                                            <option value="pcs" @selected($ing->unit === 'pcs')>pcs</option>
                                        </select>
                                        <input form="ing-{{ $ing->id }}" type="number" step="0.0001" name="cost_per_unit" value="{{ $ing->cost_per_unit }}" class="form-control form-control-sm" title="Cost per unit">
                                        <label class="small d-flex align-items-center gap-1 ms-1">
                                            <input form="ing-{{ $ing->id }}" type="checkbox" name="is_available" value="1" @checked($ing->is_available)> On
                                        </label>
                                    </div>
                                </td>
                                <td class="text-end fw-semibold">{{ number_format((float)$ing->current_stock, 1) }} {{ $ing->unit }}</td>
                                <td class="text-end text-muted">{{ number_format((float)$ing->reserved_stock, 1) }}</td>
                                <td class="text-end fw-bold">{{ number_format($ing->available_stock, 1) }}</td>
                                <td class="text-end" style="width:95px;">
                                    <input form="ing-{{ $ing->id }}" type="number" step="0.001" min="0" name="minimum_stock" value="{{ $ing->minimum_stock }}" class="form-control form-control-sm text-end">
                                </td>
                                <td class="small">
                                    {{ $ing->allergens->pluck('name')->implode(', ') ?: '—' }}
                                </td>
                                <td class="text-end">
                                    <button form="ing-{{ $ing->id }}" type="submit" class="btn btn-sm btn-coffee">Save</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No ingredients found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
