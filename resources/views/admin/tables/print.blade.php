<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>QR Card — {{ $table->name }}</title>
    <style>
        body { font-family: 'Segoe UI', system-ui, sans-serif; background: #f5f0ea; display: flex; flex-direction: column; align-items: center; padding: 2rem; margin: 0; }
        .card { background: #fff; border: 2px solid #1E1714; border-radius: 16px; padding: 2rem; text-align: center; width: 320px; }
        .brand { font-size: 1.25rem; font-weight: 700; color: #1E1714; margin-bottom: .25rem; }
        .subtitle { color: #6B5D54; font-size: .9rem; margin-bottom: 1rem; }
        .table-label { display: inline-block; background: #8B4A2B; color: #fff; font-weight: 700; padding: .35rem 1rem; border-radius: 999px; margin-bottom: 1rem; }
        .qr img { width: 220px; height: 220px; }
        .cta { margin-top: 1rem; font-weight: 600; color: #1E1714; }
        .url { margin-top: .5rem; font-size: .7rem; color: #6B5D54; word-break: break-all; }
        .no-print { margin-bottom: 1rem; }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()">Print QR Card</button>
    </div>
    <div class="card">
        <div class="brand">{{ $shopName }}</div>
        <div class="subtitle">Scan to browse menu &amp; order</div>
        <div class="table-label">{{ $table->name }}</div>
        <div class="qr"><img src="{{ $qrSvgUri }}" alt="QR Code"></div>
        <div class="cta">No app or login required</div>
        <div class="url">{{ $qrUrl }}</div>
    </div>
</body>
</html>
