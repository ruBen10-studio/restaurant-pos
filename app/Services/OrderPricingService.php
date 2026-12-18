<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\ModifierOption;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShopSetting;
use Illuminate\Validation\ValidationException;

class OrderPricingService
{
    /**
     * Authoritatively price cart items from database records.
     *
     * @param  array<int, array<string, mixed>>  $cartItems
     * @return array{items: array<int, array<string, mixed>>, subtotal: float, additional_charges: float, total_amount: float}
     */
    public function calculateCart(array $cartItems): array
    {
        $pricedItems = [];
        $subtotal = 0.0;

        foreach ($cartItems as $key => $entry) {
            $product = Product::with(['variants', 'modifierGroups.options', 'recipes.ingredient'])
                ->whereNull('archived_at')
                ->where('is_available', true)
                ->where('is_sold_out', false)
                ->find($entry['product_id'] ?? null);

            if (! $product) {
                throw ValidationException::withMessages([
                    'cart' => 'One or more products in your cart are no longer available.',
                ]);
            }

            $quantity = max(1, min(50, (int) ($entry['quantity'] ?? 1)));

            $variant = null;
            if (! empty($entry['variant_id'])) {
                $variant = ProductVariant::where('product_id', $product->id)
                    ->where('is_active', true)
                    ->find($entry['variant_id']);
            } elseif ($product->variants->where('is_active', true)->isNotEmpty()) {
                $variant = $product->variants->where('is_active', true)->firstWhere('is_default', true)
                    ?? $product->variants->where('is_active', true)->first();
            }

            $unitPrice = (float) $product->base_price + (float) ($variant?->price_adjustment ?? 0);

            $allowedGroupIds = $product->modifierGroups->pluck('id')->all();
            $optionIds = array_values(array_unique(array_map('intval', $entry['modifier_option_ids'] ?? [])));

            $modifiers = empty($optionIds)
                ? collect()
                : ModifierOption::with('group')
                    ->whereIn('id', $optionIds)
                    ->where('is_active', true)
                    ->whereIn('modifier_group_id', $allowedGroupIds)
                    ->get();

            $modifiersTotal = (float) $modifiers->sum('price_adjustment');
            $lineTotal = round(($unitPrice + $modifiersTotal) * $quantity, 2);
            $subtotal = round($subtotal + $lineTotal, 2);

            $removableIds = $product->recipes
                ->where('is_removable', true)
                ->pluck('ingredient_id')
                ->unique()
                ->all();

            $requestedRemovedIds = array_values(array_intersect(
                array_map('intval', $entry['removed_ingredient_ids'] ?? []),
                $removableIds
            ));

            $removedNames = empty($requestedRemovedIds)
                ? []
                : Ingredient::whereIn('id', $requestedRemovedIds)->pluck('name')->all();

            $pricedItems[] = [
                'cart_key' => $entry['cart_key'] ?? (string) $key,
                'product' => $product,
                'variant' => $variant,
                'modifiers' => $modifiers,
                'removed_ingredient_ids' => $requestedRemovedIds,
                'removed_ingredient_names' => $removedNames,
                'quantity' => $quantity,
                'unit_price' => round($unitPrice, 2),
                'modifiers_total' => round($modifiersTotal, 2),
                'line_total' => $lineTotal,
                'notes' => isset($entry['notes']) ? mb_substr(trim((string) $entry['notes']), 0, 255) : null,
            ];
        }

        $chargePercent = (float) ShopSetting::getValue('service_charge_percent', 0);
        $additionalCharges = $chargePercent > 0 ? round($subtotal * ($chargePercent / 100), 2) : 0.0;
        $totalAmount = round($subtotal + $additionalCharges, 2);

        return [
            'items' => $pricedItems,
            'subtotal' => $subtotal,
            'additional_charges' => $additionalCharges,
            'total_amount' => $totalAmount,
        ];
    }
}
