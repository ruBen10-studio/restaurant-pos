<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ShopSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();

        $todayOrders = Order::whereDate('created_at', $today)
            ->where('status', '!=', Order::STATUS_CANCELLED);

        $todayOrdersCount = (clone $todayOrders)->count();
        $todayOrderValue = (float) (clone $todayOrders)->sum('total_amount');
        $avgOrderValue = $todayOrdersCount > 0 ? round($todayOrderValue / $todayOrdersCount, 2) : 0.0;

        $collectedRevenue = (float) Payment::where('status', 'paid')->sum('amount');

        $pendingCount = Order::where('status', Order::STATUS_PENDING)->count();
        $preparingCount = Order::whereIn('status', [Order::STATUS_CONFIRMED, Order::STATUS_PREPARING])->count();
        $completedTodayCount = Order::whereDate('created_at', $today)
            ->where('status', Order::STATUS_COMPLETED)
            ->count();

        $lowStockIngredients = Ingredient::whereColumn('current_stock', '<=', 'minimum_stock')
            ->orderBy('current_stock')
            ->get();

        // Daily trend (last 7 days)
        $dailyTrend = collect(range(6, 0))->map(function ($daysAgo) {
            $date = Carbon::today()->subDays($daysAgo);
            $val = (float) Order::whereDate('created_at', $date)
                ->where('status', '!=', Order::STATUS_CANCELLED)
                ->sum('total_amount');

            return ['label' => $date->format('M d'), 'value' => $val];
        });

        $weeklyOrderValue = (float) Order::where('created_at', '>=', Carbon::now()->startOfWeek())
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->sum('total_amount');
        $monthlyOrderValue = (float) Order::where('created_at', '>=', Carbon::now()->startOfMonth())
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->sum('total_amount');

        $topProducts = OrderItem::select('product_name_snapshot', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(line_total) as total'))
            ->whereHas('order', fn ($q) => $q->where('status', '!=', Order::STATUS_CANCELLED))
            ->groupBy('product_name_snapshot')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();

        $salesByCategory = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->where('orders.status', '!=', Order::STATUS_CANCELLED)
            ->selectRaw("COALESCE(categories.name, 'Uncategorized') as category_name, SUM(order_items.line_total) as total")
            ->groupBy('category_name')
            ->orderByDesc('total')
            ->get();

        $busiestHours = Order::where('status', '!=', Order::STATUS_CANCELLED)
            ->get(['created_at'])
            ->groupBy(fn ($o) => $o->created_at->format('H:00'))
            ->map(fn ($group, $hour) => ['hour' => $hour, 'count' => $group->count()])
            ->sortByDesc('count')
            ->take(6)
            ->values();

        $recentOrders = Order::with(['payment', 'items'])
            ->latest()
            ->limit(8)
            ->get();

        return view('admin.dashboard', [
            'currency' => ShopSetting::getValue('currency_symbol', '₱'),
            'todayOrdersCount' => $todayOrdersCount,
            'todayOrderValue' => $todayOrderValue,
            'avgOrderValue' => $avgOrderValue,
            'collectedRevenue' => $collectedRevenue,
            'pendingCount' => $pendingCount,
            'preparingCount' => $preparingCount,
            'completedTodayCount' => $completedTodayCount,
            'lowStockIngredients' => $lowStockIngredients,
            'dailyTrend' => $dailyTrend,
            'weeklyOrderValue' => $weeklyOrderValue,
            'monthlyOrderValue' => $monthlyOrderValue,
            'topProducts' => $topProducts,
            'salesByCategory' => $salesByCategory,
            'busiestHours' => $busiestHours,
            'recentOrders' => $recentOrders,
        ]);
    }
}
