<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ShopSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$period, $start, $end] = $this->resolveDateRange($request);

        $ordersInRange = Order::whereBetween('created_at', [$start, $end]);

        $statusCounts = (clone $ordersInRange)
            ->select('status', DB::raw('COUNT(*) as count'), DB::raw('SUM(total_amount) as value'))
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $pendingOrderValue = (float) Order::whereBetween('created_at', [$start, $end])
            ->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_CONFIRMED, Order::STATUS_PREPARING, Order::STATUS_READY])
            ->sum('total_amount');

        $completedOrderValue = (float) Order::whereBetween('created_at', [$start, $end])
            ->where('status', Order::STATUS_COMPLETED)
            ->sum('total_amount');

        $collectedPayments = (float) Payment::where('status', 'paid')
            ->whereBetween('created_at', [$start, $end])
            ->sum('amount');

        $productPerformance = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.created_at', [$start, $end])
            ->where('orders.status', '!=', Order::STATUS_CANCELLED)
            ->select(
                'order_items.product_name_snapshot',
                DB::raw('SUM(order_items.quantity) as qty'),
                DB::raw('SUM(order_items.line_total) as total')
            )
            ->groupBy('order_items.product_name_snapshot')
            ->orderByDesc('qty')
            ->get();

        $categoryPerformance = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->whereBetween('orders.created_at', [$start, $end])
            ->where('orders.status', '!=', Order::STATUS_CANCELLED)
            ->selectRaw("COALESCE(categories.name, 'Uncategorized') as category_name, SUM(order_items.quantity) as qty, SUM(order_items.line_total) as total")
            ->groupBy('category_name')
            ->orderByDesc('total')
            ->get();

        $ingredientConsumption = InventoryTransaction::query()
            ->join('ingredients', 'ingredients.id', '=', 'inventory_transactions.ingredient_id')
            ->whereBetween('inventory_transactions.created_at', [$start, $end])
            ->where('inventory_transactions.type', 'consumed')
            ->select(
                'ingredients.name',
                'ingredients.unit',
                DB::raw('SUM(ABS(inventory_transactions.quantity_change)) as consumed_qty')
            )
            ->groupBy('ingredients.id', 'ingredients.name', 'ingredients.unit')
            ->orderByDesc('consumed_qty')
            ->get();

        $inventoryMovements = InventoryTransaction::whereBetween('created_at', [$start, $end])
            ->select('type', DB::raw('COUNT(*) as tx_count'), DB::raw('SUM(quantity_change) as net_change'))
            ->groupBy('type')
            ->get();

        $lowStockIngredients = Ingredient::whereColumn('current_stock', '<=', 'minimum_stock')
            ->orderBy('current_stock')
            ->get();

        $cancelledOrders = Order::whereBetween('created_at', [$start, $end])
            ->where('status', Order::STATUS_CANCELLED)
            ->latest()
            ->get();

        return view('admin.reports.index', [
            'currency' => ShopSetting::getValue('currency_symbol', '₱'),
            'period' => $period,
            'startDate' => $start->toDateString(),
            'endDate' => $end->toDateString(),
            'statusCounts' => $statusCounts,
            'pendingOrderValue' => $pendingOrderValue,
            'completedOrderValue' => $completedOrderValue,
            'collectedPayments' => $collectedPayments,
            'productPerformance' => $productPerformance,
            'bestSelling' => $productPerformance->take(5),
            'categoryPerformance' => $categoryPerformance,
            'ingredientConsumption' => $ingredientConsumption,
            'inventoryMovements' => $inventoryMovements,
            'lowStockIngredients' => $lowStockIngredients,
            'cancelledOrders' => $cancelledOrders,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$period, $start, $end] = $this->resolveDateRange($request);

        $orders = Order::with('payment')
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at')
            ->get();

        $filename = "orders-report-{$start->toDateString()}-to-{$end->toDateString()}.csv";

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order Number', 'Date', 'Table', 'Status', 'Payment Status', 'Subtotal', 'Charges', 'Total Amount']);
            foreach ($orders as $order) {
                fputcsv($out, [
                    $this->safeCsvCell($order->order_number),
                    $order->created_at->format('Y-m-d H:i:s'),
                    $this->safeCsvCell((string) $order->table_number_snapshot),
                    $order->status,
                    $order->payment?->status ?? 'unpaid',
                    $order->subtotal,
                    $order->additional_charges,
                    $order->total_amount,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function resolveDateRange(Request $request): array
    {
        $period = $request->string('period')->toString() ?: 'daily';
        $now = Carbon::now();

        return match ($period) {
            'weekly' => ['weekly', $now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'monthly' => ['monthly', $now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'custom' => [
                'custom',
                Carbon::parse($request->input('start_date', $now->toDateString()))->startOfDay(),
                Carbon::parse($request->input('end_date', $now->toDateString()))->endOfDay(),
            ],
            default => ['daily', $now->copy()->startOfDay(), $now->copy()->endOfDay()],
        };
    }

    /**
     * Guard against CSV formula injection in spreadsheet tools.
     */
    private function safeCsvCell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
