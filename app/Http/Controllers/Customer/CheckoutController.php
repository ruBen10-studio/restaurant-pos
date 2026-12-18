<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ShopSetting;
use App\Services\OrderSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function store(Request $request, OrderSubmissionService $submissionService)
    {
        $validated = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:100'],
            'allergy_notes' => ['nullable', 'string', 'max:500'],
            'special_instructions' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ]);

        $cartItems = session('cart.items', []);

        $order = $submissionService->submit($cartItems, [
            'cafe_table_id' => session('active_table_id'),
            'customer_name' => $validated['customer_name'] ?? null,
            'allergy_notes' => $validated['allergy_notes'] ?? null,
            'special_instructions' => $validated['special_instructions'] ?? null,
            'idempotency_key' => $validated['idempotency_key'],
        ]);

        session()->forget(['cart.items', 'checkout_idempotency_key']);

        return redirect()->route('customer.order.track', $order->tracking_token)
            ->with('order_just_placed', true);
    }

    public function track(string $token)
    {
        $order = Order::with(['items.modifiers', 'payment'])
            ->where('tracking_token', $token)
            ->firstOrFail();

        return view('customer.track', [
            'order' => $order,
            'currency' => ShopSetting::getValue('currency_symbol', '₱'),
            'shopName' => ShopSetting::getValue('shop_name', 'Roast & Bean Coffee Co.'),
        ]);
    }

    public function trackStatus(string $token): JsonResponse
    {
        $order = Order::where('tracking_token', $token)->firstOrFail();

        return response()->json([
            'status' => $order->status,
            'status_label' => Order::STATUSES[$order->status] ?? ucfirst($order->status),
            'updated_at' => $order->updated_at?->toIso8601String(),
        ]);
    }
}
