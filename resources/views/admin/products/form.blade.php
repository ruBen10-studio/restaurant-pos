@extends('layouts.admin')

@php $isEdit = $product->exists; @endphp

@section('title', ($isEdit ? 'Edit ' . $product->name : 'New Product') . ' — Roast & Bean POS')
@section('page_title', $isEdit ? 'Edit Product: ' . $product->name : 'Create Product')

@section('content')
<div class="mb-3">
    <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill">
        <i class="bi bi-arrow-left me-1"></i>Back to Products
    </a>
</div>

<form method="POST"
      action="{{ $isEdit ? route('admin.products.update', $product) : route('admin.products.store') }}"
      enctype="multipart/form-data"
      x-data="{ variants: @js($isEdit ? $product->variants->map(fn($v) => ['id' => $v->id, 'name' => $v->name, 'size_code' => $v->size_code, 'price_adjustment' => (float)$v->price_adjustment, 'is_default' => (bool)$v->is_default, 'is_active' => (bool)$v->is_active])->values() : []) }">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card border rounded-4 p-3 mb-3">
                <h2 class="h6 fw-bold mb-3">Basic Information</h2>
                <div class="row g-2">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Product Name</label>
                        <input type="text" name="name" value="{{ old('name', $product->name) }}" class="form-control form-control-sm" required maxlength="140">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Category</label>
                        <select name="category_id" class="form-select form-select-sm" required>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" @selected((int)old('category_id', $product->category_id) === $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Description</label>
                        <textarea name="description" rows="2" class="form-control form-control-sm" maxlength="1000">{{ old('description', $product->description) }}</textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Base Price ({{ $currency }})</label>
                        <input type="number" step="0.01" min="0" name="base_price" value="{{ old('base_price', $product->base_price ?? '0.00') }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Sort Order</label>
                        <input type="number" min="0" name="sort_order" value="{{ old('sort_order', $product->sort_order ?? 0) }}" class="form-control form-control-sm">
                    </div>
                </div>
            </div>

            <div class="card border rounded-4 p-3 mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h6 fw-bold mb-0">Size Variants (Optional)</h2>
                    <button type="button" class="btn btn-sm btn-outline-secondary"
                            @click="variants.push({id: '', name: '', size_code: '', price_adjustment: 0, is_default: false, is_active: true})">
                        <i class="bi bi-plus-lg me-1"></i>Add Variant
                    </button>
                </div>
                <p class="text-muted small mb-2">Configure size-based pricing adjustments added on top of the base price.</p>

                <template x-for="(v, idx) in variants" :key="idx">
                    <div class="row g-2 align-items-center mb-2 pb-2 border-bottom">
                        <input type="hidden" :name="`variants[${idx}][id]`" x-model="v.id">
                        <div class="col-md-4">
                            <input type="text" :name="`variants[${idx}][name]`" x-model="v.name" class="form-control form-control-sm" placeholder="e.g., Large">
                        </div>
                        <div class="col-md-2">
                            <input type="text" :name="`variants[${idx}][size_code]`" x-model="v.size_code" class="form-control form-control-sm" placeholder="L">
                        </div>
                        <div class="col-md-3">
                            <input type="number" step="0.01" :name="`variants[${idx}][price_adjustment]`" x-model="v.price_adjustment" class="form-control form-control-sm" placeholder="+0.00">
                        </div>
                        <div class="col-md-2 small">
                            <label class="me-2"><input type="checkbox" :name="`variants[${idx}][is_active]`" value="1" x-model="v.is_active"> Active</label>
                            <label><input type="checkbox" :name="`variants[${idx}][is_default]`" value="1" x-model="v.is_default"> Def</label>
                        </div>
                        <div class="col-md-1 text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger" @click="variants.splice(idx, 1)"><i class="bi bi-x"></i></button>
                        </div>
                    </div>
                </template>
                <div x-show="variants.length === 0" class="text-muted small">No variants configured (single base price).</div>
            </div>

            <div class="card border rounded-4 p-3">
                <h2 class="h6 fw-bold mb-2">Customization Groups</h2>
                @php $selectedGroups = $isEdit ? $product->modifierGroups->pluck('id')->all() : []; @endphp
                <div class="row g-2">
                    @foreach($modifierGroups as $group)
                        <div class="col-md-6">
                            <label class="border rounded-3 p-2 d-flex align-items-start gap-2 w-100 small">
                                <input class="form-check-input mt-1" type="checkbox" name="modifier_group_ids[]"
                                       value="{{ $group->id }}" @checked(in_array($group->id, old('modifier_group_ids', $selectedGroups), true))>
                                <span>
                                    <strong>{{ $group->name }}</strong>
                                    <span class="d-block text-muted">{{ $group->options->pluck('name')->implode(', ') }}</span>
                                </span>
                            </label>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border rounded-4 p-3 mb-3">
                <h2 class="h6 fw-bold mb-2">Product Image</h2>
                @if($isEdit && $product->image_path)
                    <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}"
                         class="rounded-3 border mb-2 w-100" style="max-height:200px;object-fit:cover;">
                @endif
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm">
                <div class="form-text small">JPG, PNG, or WebP up to 2MB. Replaces existing image locally.</div>
            </div>

            <div class="card border rounded-4 p-3 mb-3">
                <h2 class="h6 fw-bold mb-2">Visibility &amp; Options</h2>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="is_available" id="isAvail" value="1" @checked(old('is_available', $product->is_available))>
                    <label class="form-check-label small" for="isAvail">Available on menu</label>
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="is_sold_out" id="isSoldOut" value="1" @checked(old('is_sold_out', $product->is_sold_out))>
                    <label class="form-check-label small" for="isSoldOut">Mark as Sold Out</label>
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="is_featured" id="isFeatured" value="1" @checked(old('is_featured', $product->is_featured))>
                    <label class="form-check-label small" for="isFeatured">Featured item</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="allow_customization" id="allowCust" value="1" @checked(old('allow_customization', $product->allow_customization))>
                    <label class="form-check-label small" for="allowCust">Allow customer customization</label>
                </div>
            </div>

            <div class="card border rounded-4 p-3 mb-3">
                <h2 class="h6 fw-bold mb-2">Direct Allergens</h2>
                @php $selectedAllergens = $isEdit ? $product->directAllergens->pluck('id')->all() : []; @endphp
                @foreach($allergens as $allergen)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="allergen_ids[]" id="alg-{{ $allergen->id }}"
                               value="{{ $allergen->id }}" @checked(in_array($allergen->id, old('allergen_ids', $selectedAllergens), true))>
                        <label class="form-check-label small" for="alg-{{ $allergen->id }}">{{ $allergen->name }}</label>
                    </div>
                @endforeach
            </div>

            <button type="submit" class="btn btn-coffee w-100 rounded-pill py-2 fw-semibold">
                {{ $isEdit ? 'Save Changes' : 'Create Product' }}
            </button>
        </div>
    </div>
</form>
@endsection
