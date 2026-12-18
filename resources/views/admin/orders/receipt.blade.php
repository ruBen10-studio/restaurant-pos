<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $order->order_number }}</title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: {{ $width === '58' ? '11px' : '13px' }};
            margin: 0;
            padding: 16px;
            background: #f5f5f5;
        }
        .receipt {
            width: {{ $width === '58' ? '58mm' : '80mm' }};
            margin: 0 auto;
            background: #fff;
            padding: 10px;
            box-sizing: border-box;
        }
        .center { text-align: center; }
        .line { border-top: 1px dashed #000; margin: 8px 0; }
        .row { display: flex; justify-content: space-between; gap: 6px; }
        .bold { font-weight: bold; }
        .controls { text-align: center; margin-bottom: 12px; }
        @media print {
            body { background: #fff; padding: 0; }
            .controls { display: none !important; }
            .receipt { width: {{ $width === '58' ? '58mm' : '80mm' }}; padding: 2mm; }
            @page { size: {{ $width === '58' ? '58mm' : '80mm' }} auto; margin: 0; }
        }
    </style>
</head>
<body>
<div class="controls">
    <button onclick="window.print()">Print ({{ $width }}mm)</button>
    <a href="{{ route('admin.orders.receipt', ['order' => $order->id, 'width' => '58']) }}">58mm</a> |
    <a href="{{ route('admin.orders.receipt', ['order' => $order->id, 'width' => '80']) }}">80mm</a>
</div>

<div class="receipt">
    <div class="center bold">{{ $shopName }}</div>
    @if($shopAddress)<div class="center">{{ $shopAddress }}</div>@endif
    @if($shopPhone)<div class="center">{{ $shopPhone }}</div>@endif
    <div class="line"></div>
    <div class="row"><span>Order #:</span><span class="bold">{{ $order->order_number }}</span></div>
    <div class="row"><span>Date:</span><span>{{ $order->created_at->format('Y-m-d H:i') }}</span></div>
    <div class="row"><span>Table:</span><span>{{ $order->table_number_snapshot }}</span></div>
    <div class="row"><span>Status:</span><span>{{ \App\Models\Order::STATUSES[$order->status] ?? $order->status }}</span></div>
    <div class="row"><span>Payment:</span><span class="bold">UNPAID</span></div>
    <div class="line"></div>

    @foreach($order->items as $item)
        <div class="row bold">
            <span>{{ $item->quantity }}x {{ $item->product_name_snapshot }} {{ $item->variant_name_snapshot ? "({$item->variant_name_snapshot})" : '' }}</span>
            <span>{{ $currency }}{{ number_format((float)$item->line_total, 2) }}</span>
        </div>
        @foreach($item->modifiers as $mod)
            <div>  + {{ $mod->option_name_snapshot }}</div>
        @endforeach
        @if(!empty($item->removed_ingredients_snapshot))
            <div>  - No {{ implode(', ', $item->removed_ingredients_snapshot) }}</div>
        @endif
    @endforeach

    <div class="line"></div>
    <div class="row"><span>Subtotal:</span><span>{{ $currency }}{{ number_format((float)$order->subtotal, 2) }}</span></div>
    @if((float)$order->additional_charges > 0)
        <div class="row"><span>Charges:</span><span>{{ $currency }}{{ number_format((float)$order->additional_charges, 2) }}</span></div>
    @endif
    <div class="row bold"><span>TOTAL (UNPAID):</span><span>{{ $currency }}{{ number_format((float)$order->total_amount, 2) }}</span></div>
    <div class="line"></div>
    <div class="center bold">PAYMENT STATUS: UNPAID</div>
    @if($receiptFooter)<div class="center" style="margin-top:6px;">{{ $receiptFooter }}</div>@endif
</div>
</body>
</html>
