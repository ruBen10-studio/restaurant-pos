<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $shopName ?? 'Roast & Bean Coffee Co.')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .customer-shell { max-width: 960px; margin: 0 auto; padding-bottom: 5.5rem; }
        .category-pill { border: 1px solid var(--coffee-border); background: var(--coffee-surface); color: var(--coffee-ink); white-space: nowrap; }
        .category-pill.active { background: var(--coffee-accent); color: #fff; border-color: var(--coffee-accent); }
        .product-card { border: 1px solid var(--coffee-border); border-radius: 1rem; overflow: hidden; background: var(--coffee-surface); transition: transform .15s ease; }
        .product-card:hover { transform: translateY(-2px); }
        .product-thumb { aspect-ratio: 4/3; object-fit: cover; width: 100%; background: var(--coffee-surface-muted); }
        .sticky-cart-bar { position: fixed; bottom: 0; left: 0; right: 0; z-index: 1030; background: var(--coffee-ink); color: #fff; }
    </style>
    @stack('styles')
</head>
<body>
<header class="border-bottom bg-white sticky-top">
    <div class="container py-2 d-flex align-items-center justify-content-between gap-2" style="max-width: 960px;">
        <a href="{{ route('customer.menu') }}" class="text-decoration-none d-flex align-items-center gap-2 text-dark">
            <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;background:var(--coffee-surface-muted);color:var(--coffee-accent);">
                <i class="bi bi-cup-hot-fill"></i>
            </span>
            <div>
                <div class="fw-bold lh-sm">{{ $shopName ?? 'Roast & Bean Coffee Co.' }}</div>
                @if(!empty($tableLabel))
                    <span class="badge text-bg-light border small"><i class="bi bi-qr-code me-1"></i>{{ $tableLabel }}</span>
                @else
                    <span class="text-muted small">QR Menu</span>
                @endif
            </div>
        </a>
        <a href="{{ route('customer.cart') }}" class="btn btn-sm btn-coffee position-relative rounded-pill px-3">
            <i class="bi bi-bag me-1"></i> Cart
            @if(($cartCount ?? 0) > 0)
                <span class="badge text-bg-light text-dark ms-1">{{ $cartCount }}</span>
            @endif
        </a>
    </div>
</header>

<main class="container py-3 customer-shell">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

@stack('scripts')
</body>
</html>
