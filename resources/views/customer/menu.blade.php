@extends('layouts.customer')

@section('title', $shopName . ' — Menu')

@section('content')
<div x-data="menuCustomizer()">
    <section class="mb-3">
        @if(!empty($shopTagline))
            <p class="text-muted small mb-2">{{ $shopTagline }}</p>
        @endif
        <form method="GET" action="{{ route('customer.menu') }}" class="d-flex gap-2">
            @if($activeCategory)
                <input type="hidden" name="category" value="{{ $activeCategory }}">
            @endif
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                <input type="search" name="q" value="{{ $searchQuery }}" class="form-control" placeholder="Search coffee, matcha, pastries...">
            </div>
            @if($searchQuery || $activeCategory)
                <a href="{{ route('customer.menu') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </form>
    </section>

    <nav class="d-flex gap-2 overflow-auto pb-2 mb-3" aria-label="Menu categories">
        <a href="{{ route('customer.menu', array_filter(['q' => $searchQuery])) }}"
           class="btn btn-sm rounded-pill px-3 category-pill {{ $activeCategory === '' ? 'active' : '' }}">
            All
        </a>
        @foreach($categories as $category)
            <a href="{{ route('customer.menu', array_filter(['category' => $category->slug, 'q' => $searchQuery])) }}"
               class="btn btn-sm rounded-pill px-3 category-pill {{ $activeCategory === $category->slug ? 'active' : '' }}">
                {{ $category->name }}
            </a>
        @endforeach
    </nav>

    @if($products->isEmpty())
        <div class="text-center py-5 bg-white rounded-4 border">
            <i class="bi bi-cup-hot fs-1 text-muted"></i>
            <p class="mt-2 mb-0 text-muted">No menu items matched your search.</p>
        </div>
    @else
        <div class="row g-3">
            @foreach($products as $product)
                @php
                    $allergens = $product->allAllergens();
                @endphp
                <div class="col-6 col-md-4">
                    <article class="product-card h-100 d-flex flex-column">
                        <div class="position-relative">
                            @if($product->image_path)
                                <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" class="product-thumb">
                            @else
                                <div class="product-thumb d-flex align-items-center justify-content-center text-muted">
                                    <i class="bi bi-cup-hot fs-2"></i>
                                </div>
                            @endif
                            @if($product->is_featured)
                                <span class="badge text-bg-warning position-absolute top-0 start-0 m-2">Featured</span>
                            @endif
                            @if($product->is_sold_out)
                                <span class="badge text-bg-dark position-absolute top-0 end-0 m-2">Sold Out</span>
                            @endif
                        </div>
                        <div class="p-3 d-flex flex-column flex-grow-1">
                            <div class="text-uppercase text-muted" style="font-size: .7rem; letter-spacing: .05em;">
                                {{ $product->category?->name }}
                            </div>
                            <h2 class="h6 fw-bold mb-1">{{ $product->name }}</h2>
                            <p class="text-muted small mb-2 flex-grow-1">{{ \Illuminate\Support\Str::limit($product->description, 75) }}</p>

                            @if($allergens->isNotEmpty())
                                <div class="mb-2 d-flex flex-wrap gap-1">
                                    @foreach($allergens as $allergen)
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size:.65rem;">
                                            {{ $allergen->name }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                <span class="fw-bold">{{ $currency }}{{ number_format((float)$product->base_price, 2) }}</span>
                                <button type="button"
                                        class="btn btn-sm btn-coffee rounded-pill px-3"
                                        @disabled($product->is_sold_out)
                                        @click="openProduct({{ $product->id }})">
                                    {{ $product->is_sold_out ? 'Unavailable' : ($product->allow_customization ? 'Customize' : 'Add') }}
                                </button>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    @endif

    @if(($cartCount ?? 0) > 0)
        <div class="sticky-cart-bar py-2 px-3 shadow-lg">
            <div class="container d-flex align-items-center justify-content-between" style="max-width:960px;">
                <div>
                    <div class="small opacity-75">{{ $cartCount }} {{ \Illuminate\Support\Str::plural('item', $cartCount) }} in cart</div>
                    <div class="fw-bold">{{ $currency }}{{ number_format((float)($cartTotal ?? 0), 2) }}</div>
                </div>
                <a href="{{ route('customer.cart') }}" class="btn btn-light btn-sm rounded-pill px-4 fw-semibold">
                    View Cart & Checkout <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    @endif

    <!-- Customization Modal -->
    <div class="modal fade" id="customizeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content rounded-4">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" x-text="product?.name || 'Customize'"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" x-show="product">
                    <p class="text-muted small mb-2" x-text="product?.description"></p>

                    <template x-if="product?.allergens?.length">
                        <div class="alert alert-warning py-2 px-3 small mb-3">
                            <strong><i class="bi bi-exclamation-triangle me-1"></i>Allergens:</strong>
                            <span x-text="product.allergens.join(', ')"></span>.
                            <div class="mt-1 text-muted">Removing an ingredient does not guarantee an allergen-free product due to possible cross-contact.</div>
                        </div>
                    </template>

                    <!-- Size Variants -->
                    <template x-if="product?.variants?.length">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-uppercase">Drink Size</label>
                            <div class="d-flex flex-wrap gap-2">
                                <template x-for="variant in product.variants" :key="variant.id">
                                    <button type="button"
                                            class="btn btn-sm rounded-pill"
                                            :class="selectedVariantId === variant.id ? 'btn-coffee' : 'btn-outline-secondary'"
                                            @click="selectedVariantId = variant.id">
                                        <span x-text="variant.name"></span>
                                        <span x-show="variant.price_adjustment > 0" x-text="` (+{{ $currency }}${variant.price_adjustment.toFixed(0)})`"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- Modifier Groups -->
                    <template x-for="group in (product?.modifier_groups || [])" :key="group.id">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-uppercase" x-text="group.name"></label>
                            <div class="d-flex flex-wrap gap-2">
                                <template x-for="opt in group.options" :key="opt.id">
                                    <button type="button"
                                            class="btn btn-sm rounded-pill"
                                            :class="isOptionSelected(group, opt.id) ? 'btn-coffee' : 'btn-outline-secondary'"
                                            @click="toggleOption(group, opt.id)">
                                        <span x-text="opt.name"></span>
                                        <span x-show="opt.price_adjustment > 0" x-text="` (+{{ $currency }}${opt.price_adjustment.toFixed(0)})`"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- Removable Ingredients -->
                    <template x-if="product?.removable_ingredients?.length">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-uppercase">Remove Ingredients (Optional)</label>
                            <div class="d-flex flex-wrap gap-2">
                                <template x-for="ing in product.removable_ingredients" :key="ing.id">
                                    <label class="btn btn-sm rounded-pill"
                                           :class="removedIngredientIds.includes(ing.id) ? 'btn-danger' : 'btn-outline-secondary'">
                                        <input type="checkbox" class="d-none" :value="ing.id" x-model="removedIngredientIds">
                                        <span>No </span><span x-text="ing.name"></span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </template>

                    <div class="row g-2 align-items-center mb-2">
                        <div class="col-5">
                            <label class="form-label fw-semibold small text-uppercase mb-1">Quantity</label>
                            <div class="input-group input-group-sm">
                                <button class="btn btn-outline-secondary" type="button" @click="quantity = Math.max(1, quantity - 1)">-</button>
                                <input type="number" class="form-control text-center" x-model.number="quantity" min="1" max="50">
                                <button class="btn btn-outline-secondary" type="button" @click="quantity = Math.min(50, quantity + 1)">+</button>
                            </div>
                        </div>
                        <div class="col-7">
                            <label class="form-label fw-semibold small text-uppercase mb-1">Item Note</label>
                            <input type="text" class="form-control form-control-sm" x-model="notes" maxlength="255" placeholder="Less ice, extra hot...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <div class="fw-bold fs-5">
                        {{ $currency }}<span x-text="estimatedTotal().toFixed(2)"></span>
                    </div>
                    <button type="button" class="btn btn-coffee rounded-pill px-4" :disabled="submitting" @click="addToCart()">
                        <span x-show="!submitting">Add to Order</span>
                        <span x-show="submitting">Adding...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function menuCustomizer() {
    return {
        product: null,
        selectedVariantId: null,
        selectedSingles: {},
        selectedMultiples: [],
        removedIngredientIds: [],
        quantity: 1,
        notes: '',
        submitting: false,
        modalInstance: null,

        async openProduct(id) {
            const res = await fetch(`/menu/product/${id}`, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            this.product = await res.json();
            const defVar = this.product.variants.find(v => v.is_default) || this.product.variants[0];
            this.selectedVariantId = defVar ? defVar.id : null;
            this.selectedSingles = {};
            this.selectedMultiples = [];
            this.removedIngredientIds = [];
            this.quantity = 1;
            this.notes = '';

            for (const g of this.product.modifier_groups) {
                if (g.selection_type === 'single') {
                    const defOpt = g.options.find(o => o.is_default) || (g.is_required ? g.options[0] : null);
                    if (defOpt) this.selectedSingles[g.id] = defOpt.id;
                }
            }

            const el = document.getElementById('customizeModal');
            this.modalInstance = window.bootstrap.Modal.getOrCreateInstance(el);
            this.modalInstance.show();
        },

        isOptionSelected(group, optId) {
            if (group.selection_type === 'single') {
                return this.selectedSingles[group.id] === optId;
            }
            return this.selectedMultiples.includes(optId);
        },

        toggleOption(group, optId) {
            if (group.selection_type === 'single') {
                this.selectedSingles[group.id] = optId;
                return;
            }
            const idx = this.selectedMultiples.indexOf(optId);
            if (idx >= 0) this.selectedMultiples.splice(idx, 1);
            else this.selectedMultiples.push(optId);
        },

        estimatedTotal() {
            if (!this.product) return 0;
            let unit = Number(this.product.base_price);
            const variant = this.product.variants.find(v => v.id === this.selectedVariantId);
            if (variant) unit += Number(variant.price_adjustment);

            const selectedIds = [...Object.values(this.selectedSingles), ...this.selectedMultiples];
            for (const g of this.product.modifier_groups) {
                for (const o of g.options) {
                    if (selectedIds.includes(o.id)) unit += Number(o.price_adjustment);
                }
            }
            return unit * Math.max(1, Number(this.quantity || 1));
        },

        async addToCart() {
            if (!this.product || this.submitting) return;
            this.submitting = true;
            const modifierIds = [...Object.values(this.selectedSingles), ...this.selectedMultiples];

            const res = await fetch(`{{ route('customer.cart.add') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    product_id: this.product.id,
                    variant_id: this.selectedVariantId,
                    modifier_option_ids: modifierIds,
                    removed_ingredient_ids: this.removedIngredientIds,
                    quantity: this.quantity,
                    notes: this.notes,
                }),
            });

            this.submitting = false;
            if (res.ok) {
                window.location.reload();
            } else {
                alert('Could not add item. Please check availability.');
            }
        }
    };
}
</script>
@endpush
