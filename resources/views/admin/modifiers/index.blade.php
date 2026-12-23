@extends('layouts.admin')

@section('title', 'Customizations & Add-on Pricing — Roast & Bean POS')
@section('page_title', 'Customizations & Add-on Pricing')

@section('content')
<div class="mb-3">
    <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill">
        <i class="bi bi-arrow-left me-1"></i>Back to Products
    </a>
</div>

<div class="d-flex flex-column gap-3">
    @foreach($groups as $group)
        <div class="card border rounded-4 p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <h2 class="h6 fw-bold mb-0">{{ $group->name }}</h2>
                    <span class="small text-muted">Selection: {{ ucfirst($group->selection_type) }} · {{ $group->is_required ? 'Required' : 'Optional' }}</span>
                </div>
            </div>

            <div class="table-responsive mb-3">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:70px;">Sort</th>
                            <th>Option Name</th>
                            <th style="width:140px;">Price Add ({{ $currency }})</th>
                            <th class="text-center" style="width:90px;">Active</th>
                            <th class="text-end" style="width:90px;">Save</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($group->options as $option)
                            <tr>
                                <td>
                                    <form id="opt-{{ $option->id }}" method="POST" action="{{ route('admin.modifiers.options.update', $option) }}">
                                        @csrf
                                        @method('PUT')
                                    </form>
                                    <input form="opt-{{ $option->id }}" type="number" name="sort_order" value="{{ $option->sort_order }}" class="form-control form-control-sm text-center">
                                </td>
                                <td>
                                    <input form="opt-{{ $option->id }}" type="text" name="name" value="{{ $option->name }}" required class="form-control form-control-sm">
                                </td>
                                <td>
                                    <input form="opt-{{ $option->id }}" type="number" step="0.01" min="0" name="price_adjustment" value="{{ $option->price_adjustment }}" required class="form-control form-control-sm">
                                </td>
                                <td class="text-center">
                                    <input form="opt-{{ $option->id }}" class="form-check-input" type="checkbox" name="is_active" value="1" @checked($option->is_active)>
                                </td>
                                <td class="text-end">
                                    <button form="opt-{{ $option->id }}" type="submit" class="btn btn-sm btn-coffee">Save</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <form method="POST" action="{{ route('admin.modifiers.options.store', $group) }}" class="row g-2 align-items-end border-top pt-2">
                @csrf
                <div class="col-md-5">
                    <label class="form-label small mb-1">Add New Option</label>
                    <input type="text" name="name" class="form-control form-control-sm" required placeholder="e.g., Almond Milk">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Price Adjustment ({{ $currency }})</label>
                    <input type="number" step="0.01" min="0" name="price_adjustment" value="0" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-sm btn-outline-dark w-100">Add Option</button>
                </div>
            </form>
        </div>
    @endforeach
</div>
@endsection
