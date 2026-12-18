<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use App\Models\ModifierIngredientUsage;
use App\Models\Order;
use App\Models\ProductRecipe;
use App\Models\StockReservation;
use Illuminate\Validation\ValidationException;

class InventoryReservationService
{
    /**
     * Calculate required ingredient quantities for priced cart items.
     *
     * @param  array<int, array<string, mixed>>  $pricedItems
     * @return array<int, float> [ingredient_id => total_quantity]
     */
    public function calculateRequiredIngredients(array $pricedItems): array
    {
        $requirements = [];

        foreach ($pricedItems as $item) {
            $product = $item['product'];
            $variant = $item['variant'];
            $quantity = (int) $item['quantity'];
            $removedIds = $item['removed_ingredient_ids'] ?? [];
            $modifiers = $item['modifiers'];

            $recipes = ProductRecipe::where('product_id', $product->id)
                ->where(function ($q) use ($variant) {
                    if ($variant) {
                        $q->where('product_variant_id', $variant->id)->orWhereNull('product_variant_id');
                    } else {
                        $q->whereNull('product_variant_id');
                    }
                })
                ->get();

            $itemIngredients = [];
            foreach ($recipes as $recipe) {
                if ($recipe->is_removable && in_array($recipe->ingredient_id, $removedIds, true)) {
                    continue;
                }
                $itemIngredients[$recipe->ingredient_id] = ($itemIngredients[$recipe->ingredient_id] ?? 0.0) + (float) $recipe->quantity;
            }

            $modifierIds = $modifiers->pluck('id')->all();
            if (! empty($modifierIds)) {
                $usages = ModifierIngredientUsage::whereIn('modifier_option_id', $modifierIds)->get();
                foreach ($usages as $usage) {
                    if ($usage->replaces_base_ingredient_id && isset($itemIngredients[$usage->replaces_base_ingredient_id])) {
                        $replacedQty = $itemIngredients[$usage->replaces_base_ingredient_id];
                        unset($itemIngredients[$usage->replaces_base_ingredient_id]);
                        $itemIngredients[$usage->ingredient_id] = ($itemIngredients[$usage->ingredient_id] ?? 0.0) + $replacedQty;
                    } else {
                        $itemIngredients[$usage->ingredient_id] = ($itemIngredients[$usage->ingredient_id] ?? 0.0) + (float) $usage->quantity;
                    }
                }
            }

            foreach ($itemIngredients as $ingredientId => $perUnitQty) {
                $requirements[$ingredientId] = ($requirements[$ingredientId] ?? 0.0) + ($perUnitQty * $quantity);
            }
        }

        return array_filter($requirements, fn ($qty) => $qty > 0);
    }

    /**
     * Lock ingredients and reserve stock for an order inside an active DB transaction.
     *
     * @param  array<int, array<string, mixed>>  $pricedItems
     */
    public function reserveForOrder(Order $order, array $pricedItems): void
    {
        $requirements = $this->calculateRequiredIngredients($pricedItems);
        if (empty($requirements)) {
            return;
        }

        ksort($requirements);
        $ingredients = Ingredient::whereIn('id', array_keys($requirements))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($requirements as $ingredientId => $needed) {
            $ingredient = $ingredients->get($ingredientId);
            if (! $ingredient || ! $ingredient->is_available) {
                throw ValidationException::withMessages([
                    'cart' => 'An ingredient required for your order is currently unavailable.',
                ]);
            }

            $available = (float) $ingredient->current_stock - (float) $ingredient->reserved_stock;
            if ($available < $needed) {
                throw ValidationException::withMessages([
                    'cart' => "Insufficient stock for {$ingredient->name}. Please adjust your order.",
                ]);
            }

            $ingredient->reserved_stock = (float) $ingredient->reserved_stock + $needed;
            $ingredient->save();

            StockReservation::create([
                'order_id' => $order->id,
                'ingredient_id' => $ingredient->id,
                'quantity' => $needed,
                'status' => StockReservation::STATUS_RESERVED,
            ]);

            InventoryTransaction::create([
                'ingredient_id' => $ingredient->id,
                'order_id' => $order->id,
                'type' => 'reserved',
                'quantity_change' => -$needed,
                'balance_after' => (float) $ingredient->current_stock - (float) $ingredient->reserved_stock,
                'notes' => "Reserved for order {$order->order_number}",
            ]);
        }
    }

    public function consumeForOrder(Order $order, ?int $userId = null): void
    {
        $reservations = StockReservation::where('order_id', $order->id)
            ->where('status', StockReservation::STATUS_RESERVED)
            ->orderBy('ingredient_id')
            ->get();

        if ($reservations->isEmpty()) {
            return;
        }

        $ingredients = Ingredient::whereIn('id', $reservations->pluck('ingredient_id'))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($reservations as $res) {
            $ingredient = $ingredients->get($res->ingredient_id);
            if (! $ingredient) {
                continue;
            }

            $qty = (float) $res->quantity;
            $ingredient->reserved_stock = max(0, (float) $ingredient->reserved_stock - $qty);
            $ingredient->current_stock = max(0, (float) $ingredient->current_stock - $qty);
            $ingredient->save();

            $res->update(['status' => StockReservation::STATUS_CONSUMED]);

            InventoryTransaction::create([
                'ingredient_id' => $ingredient->id,
                'order_id' => $order->id,
                'user_id' => $userId,
                'type' => 'consumed',
                'quantity_change' => -$qty,
                'balance_after' => (float) $ingredient->current_stock,
                'notes' => "Consumed for order {$order->order_number}",
            ]);
        }
    }

    public function releaseForOrder(Order $order, ?int $userId = null): void
    {
        $reservations = StockReservation::where('order_id', $order->id)
            ->where('status', StockReservation::STATUS_RESERVED)
            ->orderBy('ingredient_id')
            ->get();

        if ($reservations->isEmpty()) {
            return;
        }

        $ingredients = Ingredient::whereIn('id', $reservations->pluck('ingredient_id'))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($reservations as $res) {
            $ingredient = $ingredients->get($res->ingredient_id);
            if (! $ingredient) {
                continue;
            }

            $qty = (float) $res->quantity;
            $ingredient->reserved_stock = max(0, (float) $ingredient->reserved_stock - $qty);
            $ingredient->save();

            $res->update(['status' => StockReservation::STATUS_RELEASED]);

            InventoryTransaction::create([
                'ingredient_id' => $ingredient->id,
                'order_id' => $order->id,
                'user_id' => $userId,
                'type' => 'released',
                'quantity_change' => $qty,
                'balance_after' => (float) $ingredient->current_stock - (float) $ingredient->reserved_stock,
                'notes' => "Released from cancelled order {$order->order_number}",
            ]);
        }
    }
}
