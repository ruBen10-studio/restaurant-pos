@extends('layouts.admin')

@section('title', 'Recipes — Roast & Bean POS')
@section('page_title', 'Product Recipes')

@section('content')
<div class="card border rounded-4 p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-6">
            <label class="form-label small fw-semibold mb-1">Select Product</label>
            <select name="product_id" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach($products as $p)
                    <option value="{{ $p->id }}" @selected($selectedProduct && $selectedProduct->id === $p->id)>
                        {{ $p->name }} ({{ $p->category?->name }})
                    </option>
                @endforeach
            </select>
        </div>
    </form>
</div>

@if($selectedProduct)
    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card border rounded-4 p-3">
                <h2 class="h6 fw-bold mb-3">Add / Update Recipe Ingredient for {{ $selectedProduct->name }}</h2>
                <form method="POST" action="{{ route('admin.recipes.store') }}">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $selectedProduct->id }}">

                    @if($selectedProduct->variants->isNotEmpty())
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Size Variant (Optional)</label>
                            <select name="product_variant_id" class="form-select form-select-sm">
                                <option value="">All Sizes / Base</option>
                                @foreach($selectedProduct->variants as $v)
                                    <option value="{{ $v->id }}">{{ $v->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Ingredient</label>
                        <select name="ingredient_id" class="form-select form-select-sm" required>
                            @foreach($ingredients as $ing)
                                <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Quantity</label>
                        <input type="number" step="0.001" min="0.001" name="quantity" class="form-control form-control-sm" required placeholder="e.g., 18">
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_removable" value="1" id="remIng">
                        <label class="form-check-label small" for="remIng">Customer can remove this ingredient</label>
                    </div>

                    <button type="submit" class="btn btn-coffee btn-sm w-100 rounded-pill">Save Recipe Line</button>
                </form>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border rounded-4 p-3">
                <h2 class="h6 fw-bold mb-3">Current Recipe Lines ({{ $selectedProduct->recipes->count() }})</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Size</th>
                                <th>Ingredient</th>
                                <th class="text-end">Quantity</th>
                                <th class="text-center">Removable</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($selectedProduct->recipes as $recipe)
                                <tr>
                                    <td>{{ $recipe->variant?->name ?? 'Base / All' }}</td>
                                    <td class="fw-semibold">{{ $recipe->ingredient?->name }}</td>
                                    <td class="text-end">{{ (float)$recipe->quantity }} {{ $recipe->ingredient?->unit }}</td>
                                    <td class="text-center">
                                        @if($recipe->is_removable)
                                            <span class="badge text-bg-info">Yes</span>
                                        @else
                                            <span class="text-muted small">No</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('admin.recipes.destroy', $recipe) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">No recipe ingredients assigned yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection
