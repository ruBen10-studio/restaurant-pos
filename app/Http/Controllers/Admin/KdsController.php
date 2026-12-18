<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;

class KdsController extends Controller
{
    public function index()
    {
        $orders = Order::with(['items.modifiers'])
            ->whereIn('status', [
                Order::STATUS_PENDING,
                Order::STATUS_CONFIRMED,
                Order::STATUS_PREPARING,
                Order::STATUS_READY,
            ])
            ->orderBy('created_at')
            ->get();

        return view('admin.kds.index', [
            'orders' => $orders,
        ]);
    }
}
