<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ShopSetting;
use App\Services\OrderPricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CartController extends Controller
{
    public function index(OrderPricingService $pricingService)
    {
        $rawItems = session('cart.items', []);
        $summary = empty($rawItems)
            ? ['items' => [], 'subtotal' => 0, 'additional_charges' => 0, 'total_amount' => 0]
            : $pricingService->calculateCart($rawItems);

        if (! session()->has('checkout_idempotency_key')) {
            session(['checkout_idempotency_key' => (string) Str::uuid()]);
        }

        return view('customer.cart', [
            'cart' => $summary,
            'currency' => ShopSetting::getValue('currency_symbol', '₱'),
            'shopName' => ShopSetting::getValue('shop_name', 'Roast & Bean Coffee Co.'),
            'tableLabel' => session('active_table_label'),
            'idempotencyKey' => session('checkout_idempotency_key'),
        ]);
    }

    public function add(Request $request, OrderPricingService $pricingService)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer'],
            'modifier_option_ids' => ['nullable', 'array'],
            'modifier_option_ids.*' => ['integer'],
            'removed_ingredient_ids' => ['nullable', 'array'],
            'removed_ingredient_ids.*' => ['integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        // Validate against DB pricing service before storing
        $pricingService->calculateCart([$validated]);

        $items = session('cart.items', []);
        $modifierIds = array_values(array_unique(array_map('intval', $validated['modifier_option_ids'] ?? [])));
        sort($modifierIds);
        $removedIds = array_values(array_unique(array_map('intval', $validated['removed_ingredient_ids'] ?? [])));
        sort($removedIds);

        $signature = md5(json_encode([
            (int) $validated['product_id'],
            $validated['variant_id'] ? (int) $validated['variant_id'] : null,
            $modifierIds,
            $removedIds,
            trim((string) ($validated['notes'] ?? '')),
        ]));

        if (isset($items[$signature])) {
            $items[$signature]['quantity'] = min(50, $items[$signature]['quantity'] + (int) $validated['quantity']);
        } else {
            $items[$signature] = [
                'cart_key' => $signature,
                'product_id' => (int) $validated['product_id'],
                'variant_id' => $validated['variant_id'] ? (int) $validated['variant_id'] : null,
                'modifier_option_ids' => $modifierIds,
                'removed_ingredient_ids' => $removedIds,
                'quantity' => (int) $validated['quantity'],
                'notes' => $validated['notes'] ?? null,
            ];
        }

        session(['cart.items' => $items]);

        if ($request->expectsJson()) {
            $summary = $pricingService->calculateCart($items);

            return response()->json([
                'message' => 'Added to cart.',
                'cart_count' => collect($summary['items'])->sum('quantity'),
                'cart_total' => $summary['total_amount'],
            ]);
        }

        return redirect()->route('customer.menu')->with('success', 'Item added to your order.');
    }

    public function update(Request $request, string $cartKey)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $items = session('cart.items', []);
        if (isset($items[$cartKey])) {
            $items[$cartKey]['quantity'] = (int) $validated['quantity'];
            session(['cart.items' => $items]);
        }

        return redirect()->route('customer.cart');
    }

    public function remove(string $cartKey)
    {
        $items = session('cart.items', []);
        unset($items[$cartKey]);
        session(['cart.items' => $items]);

        return redirect()->route('customer.cart')->with('success', 'Item removed from cart.');
    }
}
