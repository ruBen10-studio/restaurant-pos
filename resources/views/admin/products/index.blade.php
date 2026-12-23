@extends('layouts.admin')

@section('title', 'Products — Roast & Bean POS')
@section('page_title', 'Products')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
        <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" style="width:220px;" placeholder="Search product...">
        <select name="category_id" class="form-select form-select-sm" style="width:170px;">
            <option value="">All Categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <div class="form-check ms-1">
            <input class="form-check-input" type="checkbox" name="archived" value="1" id="showArchived" @checked($showArchived)>
            <label class="form-check-label small" for="showArchived">Archived</label>
        </div>
        <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
    </form>

    <div class="d-flex gap-2">
        <a href="{{ route('admin.modifiers.index') }}" class="btn btn-sm btn-outline-dark">
            <i class="bi bi-sliders me-1"></i>Customizations &amp; Add-on Pricing
        </a>
        <a href="{{ route('admin.products.create') }}" class="btn btn-sm btn-coffee rounded-pill px-3">
            <i class="bi bi-plus-lg me-1"></i>New Product
        </a>
    </div>
</div>

<div class="card border rounded-4 p-3">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th class="text-end">Base Price</th>
                    <th>Variants</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if($product->image_path)
                                    <img src="{{ asset('storage/' . $product->image_path) }}" alt="" class="rounded" style="width:44px;height:44px;object-fit:cover;">
                                @endif
                                <div>
                                    <div class="fw-semibold">
                                        {{ $product->name }}
                                        @if($product->is_featured)
                                            <span class="badge text-bg-warning ms-1">Featured</span>
                                        @endif
                                    </div>
                                    <div class="small text-muted">{{ \Illuminate\Support\Str::limit($product->description, 55) }}</div>
                                </div>
                            </div>
                        </td>
                        <td>{{ $product->category?->name }}</td>
                        <td class="text-end fw-semibold">{{ $currency }}{{ number_format((float)$product->base_price, 2) }}</td>
                        <td class="small text-muted">
                            {{ $product->variants->pluck('name')->implode(', ') ?: 'Single size' }}
                        </td>
                        <td>
                            @if($product->archived_at)
                                <span class="badge text-bg-secondary">Archived</span>
                            @elseif($product->is_sold_out)
                                <span class="badge text-bg-danger">Sold Out</span>
                            @elseif($product->is_available)
                                <span class="badge text-bg-success">Available</span>
                            @else
                                <span class="badge text-bg-warning">Hidden</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            @if(!$product->archived_at)
                                <form method="POST" action="{{ route('admin.products.sold-out', $product) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-warning">
                                        {{ $product->is_sold_out ? 'Restock' : 'Sold Out' }}
                                    </button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.products.archive', $product) }}" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-outline-secondary">
                                    {{ $product->archived_at ? 'Restore' : 'Archive' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No products found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $products->links() }}</div>
@endsection
