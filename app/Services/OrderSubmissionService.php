<?php

namespace App\Services;

use App\Models\CafeTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderSubmissionService
{
    public function __construct(
        private readonly OrderPricingService $pricingService,
        private readonly InventoryReservationService $inventoryService,
    ) {}

    /**
     * Submit a customer order inside a DB transaction with idempotency and stock reservation.
     *
     * @param  array<int, array<string, mixed>>  $cartItems
     * @param  array<string, mixed>  $meta
     */
    public function submit(array $cartItems, array $meta): Order
    {
        if (empty($cartItems)) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        $idempotencyKey = ! empty($meta['idempotency_key']) ? (string) $meta['idempotency_key'] : null;

        if ($idempotencyKey) {
            $existing = Order::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($cartItems, $meta, $idempotencyKey) {
            $priced = $this->pricingService->calculateCart($cartItems);

            $table = null;
            if (! empty($meta['cafe_table_id'])) {
                $table = CafeTable::where('is_active', true)->find($meta['cafe_table_id']);
            }

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'tracking_token' => Str::random(48),
                'idempotency_key' => $idempotencyKey,
                'cafe_table_id' => $table?->id,
                'table_number_snapshot' => $table ? ($table->is_general_shop ? 'Takeout / Counter' : $table->table_number) : 'Counter',
                'customer_name' => ! empty($meta['customer_name']) ? mb_substr(trim((string) $meta['customer_name']), 0, 100) : null,
                'allergy_notes' => ! empty($meta['allergy_notes']) ? mb_substr(trim((string) $meta['allergy_notes']), 0, 500) : null,
                'special_instructions' => ! empty($meta['special_instructions']) ? mb_substr(trim((string) $meta['special_instructions']), 0, 500) : null,
                'status' => Order::STATUS_PENDING,
                'subtotal' => $priced['subtotal'],
                'additional_charges' => $priced['additional_charges'],
                'total_amount' => $priced['total_amount'],
            ]);

            foreach ($priced['items'] as $item) {
                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product']->id,
                    'product_variant_id' => $item['variant']?->id,
                    'product_name_snapshot' => $item['product']->name,
                    'variant_name_snapshot' => $item['variant']?->name,
                    'unit_price_snapshot' => $item['unit_price'],
                    'modifiers_total_snapshot' => $item['modifiers_total'],
                    'quantity' => $item['quantity'],
                    'line_total' => $item['line_total'],
                    'removed_ingredients_snapshot' => $item['removed_ingredient_names'],
                    'special_notes' => $item['notes'],
                ]);

                foreach ($item['modifiers'] as $mod) {
                    OrderItemModifier::create([
                        'order_item_id' => $orderItem->id,
                        'modifier_option_id' => $mod->id,
                        'group_name_snapshot' => $mod->group?->name ?? 'Option',
                        'option_name_snapshot' => $mod->name,
                        'price_snapshot' => $mod->price_adjustment,
                    ]);
                }
            }

            $this->inventoryService->reserveForOrder($order, $priced['items']);

            Payment::create([
                'order_id' => $order->id,
                'status' => Payment::STATUS_UNPAID,
                'amount' => $priced['total_amount'],
            ]);

            return $order;
        });
    }

    private function generateOrderNumber(): string
    {
        return 'RB-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));
    }
}
