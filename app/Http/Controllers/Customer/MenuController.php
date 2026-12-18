<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CafeTable;
use App\Models\Category;
use App\Models\Product;
use App\Models\ShopSetting;
use App\Services\OrderPricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function scanQr(string $token)
    {
        $table = CafeTable::where('qr_token', $token)->where('is_active', true)->first();

        if (! $table) {
            return response()->view('customer.qr-invalid', [], 404);
        }

        session([
            'active_table_id' => $table->id,
            'active_table_label' => $table->is_general_shop ? 'Counter / Takeout' : $table->name,
        ]);

        return redirect()->route('customer.menu');
    }

    public function index(Request $request, OrderPricingService $pricingService)
    {
        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $query = Product::with(['category', 'variants', 'directAllergens', 'recipes.ingredient.allergens'])
            ->whereNull('archived_at')
            ->where('is_available', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->orderBy('sort_order');

        if ($request->filled('category')) {
            $slug = (string) $request->string('category');
            $query->whereHas('category', fn ($q) => $q->where('slug', $slug));
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->string('q'));
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }

        $products = $query->get();

        $cartItems = session('cart.items', []);
        $cartSummary = empty($cartItems)
            ? ['items' => [], 'subtotal' => 0, 'total_amount' => 0]
            : $pricingService->calculateCart($cartItems);

        return view('customer.menu', [
            'categories' => $categories,
            'products' => $products,
            'activeCategory' => $request->string('category')->toString(),
            'searchQuery' => $request->string('q')->toString(),
            'cartCount' => collect($cartSummary['items'])->sum('quantity'),
            'cartTotal' => $cartSummary['total_amount'],
            'shopName' => ShopSetting::getValue('shop_name', 'Roast & Bean Coffee Co.'),
            'shopTagline' => ShopSetting::getValue('shop_tagline', ''),
            'currency' => ShopSetting::getValue('currency_symbol', '₱'),
            'tableLabel' => session('active_table_label'),
        ]);
    }

    public function productDetails(Product $product): JsonResponse
    {
        abort_if($product->archived_at !== null || ! $product->is_available, 404);

        $product->load([
            'category',
            'variants' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
            'modifierGroups' => fn ($q) => $q->where('is_active', true)->orderBy('product_modifier_group.sort_order'),
            'modifierGroups.options' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
            'recipes.ingredient.allergens',
            'directAllergens',
        ]);

        $removableIngredients = $product->recipes
            ->where('is_removable', true)
            ->unique('ingredient_id')
            ->map(fn ($r) => [
                'id' => $r->ingredient_id,
                'name' => $r->ingredient?->name,
            ])
            ->filter(fn ($i) => ! empty($i['name']))
            ->values();

        return response()->json([
            'id' => $product->id,
            'name' => $product->name,
            'description' => $product->description,
            'base_price' => (float) $product->base_price,
            'image_url' => $product->image_path ? asset('storage/' . $product->image_path) : null,
            'is_sold_out' => (bool) $product->is_sold_out,
            'allow_customization' => (bool) $product->allow_customization,
            'allergens' => $product->allAllergens()->pluck('name')->values(),
            'variants' => $product->variants->map(fn ($v) => [
                'id' => $v->id,
                'name' => $v->name,
                'price_adjustment' => (float) $v->price_adjustment,
                'is_default' => (bool) $v->is_default,
            ])->values(),
            'modifier_groups' => $product->modifierGroups->map(fn ($g) => [
                'id' => $g->id,
                'name' => $g->name,
                'slug' => $g->slug,
                'selection_type' => $g->selection_type,
                'is_required' => (bool) $g->is_required,
                'options' => $g->options->map(fn ($o) => [
                    'id' => $o->id,
                    'name' => $o->name,
                    'price_adjustment' => (float) $o->price_adjustment,
                    'is_default' => (bool) $o->is_default,
                ])->values(),
            ])->values(),
            'removable_ingredients' => $removableIngredients,
        ]);
    }
}
