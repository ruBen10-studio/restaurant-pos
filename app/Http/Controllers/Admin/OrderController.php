<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\ShopSetting;
use App\Services\InventoryReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->string('status')->toString();
        $search = trim($request->string('q')->toString());

        $query = Order::with(['items.modifiers', 'items.product', 'payment'])->latest();

        if ($status !== '' && array_key_exists($status, Order::STATUSES)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('table_number_snapshot', 'like', "%{$search}%");
            });
        }

        $orders = $query->paginate(20)->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'activeStatus' => $status,
            'search' => $search,
            'currency' => ShopSetting::getValue('currency_symbol', '₱'),
            'pendingCount' => Order::where('status', Order::STATUS_PENDING)->count(),
            'latestOrderId' => Order::max('id') ?? 0,
        ]);
    }

    public function poll(): JsonResponse
    {
        return response()->json([
            'pending_count' => Order::where('status', Order::STATUS_PENDING)->count(),
            'latest_order_id' => Order::max('id') ?? 0,
        ]);
    }

    public function updateStatus(Request $request, Order $order, InventoryReservationService $inventoryService)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:' . implode(',', array_keys(Order::STATUSES))],
        ]);

        $newStatus = $validated['status'];
        $oldStatus = $order->status;

        if ($newStatus === $oldStatus) {
            return back();
        }

        DB::transaction(function () use ($order, $newStatus, $oldStatus, $inventoryService) {
            $now = now();
            $updates = ['status' => $newStatus];

            if ($newStatus === Order::STATUS_CONFIRMED && ! $order->confirmed_at) {
                $updates['confirmed_at'] = $now;
            }
            if ($newStatus === Order::STATUS_PREPARING) {
                $updates['preparing_at'] = $now;
                $inventoryService->consumeForOrder($order, auth()->id());
            }
            if ($newStatus === Order::STATUS_READY) {
                $updates['ready_at'] = $now;
                $inventoryService->consumeForOrder($order, auth()->id());
            }
            if ($newStatus === Order::STATUS_COMPLETED) {
                $updates['completed_at'] = $now;
                $inventoryService->consumeForOrder($order, auth()->id());
            }
            if ($newStatus === Order::STATUS_CANCELLED) {
                $updates['cancelled_at'] = $now;
                if (in_array($oldStatus, [Order::STATUS_PENDING, Order::STATUS_CONFIRMED], true)) {
                    $inventoryService->releaseForOrder($order, auth()->id());
                } else {
                    foreach ($order->reservations()->where('status', 'consumed')->get() as $res) {
                        InventoryTransaction::create([
                            'ingredient_id' => $res->ingredient_id,
                            'order_id' => $order->id,
                            'user_id' => auth()->id(),
                            'type' => 'wastage',
                            'quantity_change' => 0,
                            'balance_after' => (float) $res->ingredient->current_stock,
                            'notes' => "Cancelled after preparation ({$order->order_number})",
                        ]);
                    }
                }
            }

            $order->update($updates);

            ActivityLog::record('order.status_updated', $order, [
                'from' => $oldStatus,
                'to' => $newStatus,
            ]);
        });

        return back()->with('success', "Order {$order->order_number} updated to " . Order::STATUSES[$newStatus] . '.');
    }

    public function receipt(Request $request, Order $order)
    {
        $order->load(['items.modifiers', 'payment']);
        $width = $request->string('width')->toString() === '58' ? '58' : '80';

        return view('admin.orders.receipt', [
            'order' => $order,
            'width' => $width,
            'currency' => ShopSetting::getValue('currency_symbol', '₱'),
            'shopName' => ShopSetting::getValue('shop_name', 'Roast & Bean Coffee Co.'),
            'shopAddress' => ShopSetting::getValue('shop_address', ''),
            'shopPhone' => ShopSetting::getValue('shop_phone', ''),
            'receiptFooter' => ShopSetting::getValue('receipt_footer', ''),
        ]);
    }
}
