@extends('layouts.admin')

@section('title', 'Categories — Roast & Bean POS')
@section('page_title', 'Categories')

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card border rounded-4 p-3">
            <h2 class="h6 fw-bold mb-3">Add Category</h2>
            <form method="POST" action="{{ route('admin.categories.store') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Name</label>
                    <input type="text" name="name" class="form-control form-control-sm" required maxlength="100" placeholder="e.g., Seasonal Drinks">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Description</label>
                    <input type="text" name="description" class="form-control form-control-sm" maxlength="255" placeholder="Short description">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Sort Order</label>
                    <input type="number" name="sort_order" value="{{ $categories->count() + 1 }}" min="0" class="form-control form-control-sm">
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="is_active" id="newCatActive" value="1" checked>
                    <label class="form-check-label small" for="newCatActive">Active on customer menu</label>
                </div>
                <button type="submit" class="btn btn-coffee btn-sm w-100 rounded-pill">Create Category</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border rounded-4 p-3">
            <h2 class="h6 fw-bold mb-3">Menu Categories ({{ $categories->count() }})</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:70px;">Sort</th>
                            <th>Name &amp; Description</th>
                            <th class="text-center">Products</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categories as $category)
                            <tr>
                                <td>
                                    <form id="cat-form-{{ $category->id }}" method="POST" action="{{ route('admin.categories.update', $category) }}">
                                        @csrf
                                        @method('PUT')
                                    </form>
                                    <input form="cat-form-{{ $category->id }}" type="number" name="sort_order" value="{{ $category->sort_order }}"
                                           min="0" class="form-control form-control-sm text-center">
                                </td>
                                <td>
                                    <input form="cat-form-{{ $category->id }}" type="text" name="name" value="{{ $category->name }}"
                                           required maxlength="100" class="form-control form-control-sm fw-semibold mb-1">
                                    <input form="cat-form-{{ $category->id }}" type="text" name="description" value="{{ $category->description }}"
                                           maxlength="255" placeholder="Description" class="form-control form-control-sm text-muted">
                                </td>
                                <td class="text-center">{{ $category->products_count }}</td>
                                <td class="text-center">
                                    <div class="form-check d-inline-block">
                                        <input form="cat-form-{{ $category->id }}" class="form-check-input" type="checkbox"
                                               name="is_active" value="1" @checked($category->is_active) aria-label="Active">
                                    </div>
                                    <div class="small">
                                        <span class="badge {{ $category->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                            {{ $category->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button form="cat-form-{{ $category->id }}" type="submit" class="btn btn-sm btn-coffee">Save</button>
                                    <form method="POST" action="{{ route('admin.categories.toggle', $category) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                                            {{ $category->is_active ? 'Disable' : 'Enable' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No categories yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
