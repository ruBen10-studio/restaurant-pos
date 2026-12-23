<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin — Roast & Bean POS')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .admin-wrapper { min-height: 100vh; display: flex; }
        .admin-sidebar { width: 256px; background: #1E1714; color: #F5EFEA; flex-shrink: 0; }
        .admin-sidebar .nav-link { color: rgba(245, 239, 234, 0.78); border-radius: .5rem; padding: .5rem .75rem; font-size: .9rem; }
        .admin-sidebar .nav-link:hover,
        .admin-sidebar .nav-link.active { background: rgba(255, 255, 255, 0.12); color: #fff; }
        .admin-main { flex-grow: 1; min-width: 0; background: var(--coffee-bg); }
        @media (max-width: 991.98px) {
            .admin-sidebar { display: none; }
        }
    </style>
    @stack('styles')
</head>
<body>
<div class="admin-wrapper">
    <aside class="admin-sidebar p-3 d-none d-lg-flex flex-column no-print">
        <a href="{{ route('admin.dashboard') }}" class="text-decoration-none text-white d-flex align-items-center gap-2 mb-4 px-2">
            <i class="bi bi-cup-hot-fill fs-5 text-warning"></i>
            <div>
                <div class="fw-bold lh-sm">Roast &amp; Bean</div>
                <div class="small opacity-75" style="font-size:.72rem;">Staff &amp; POS</div>
            </div>
        </a>

        @php
            $u = auth()->user();
            $nav = [
                ['route' => 'admin.dashboard', 'icon' => 'bi-speedometer2', 'label' => 'Dashboard', 'perm' => 'dashboard.view'],
                ['route' => 'admin.orders.index', 'icon' => 'bi-receipt', 'label' => 'Orders', 'perm' => 'orders.view'],
                ['route' => 'admin.kds.index', 'icon' => 'bi-display', 'label' => 'Kitchen Display', 'perm' => 'kds.view'],
                ['route' => 'admin.products.index', 'icon' => 'bi-cup-straw', 'label' => 'Products', 'perm' => 'products.manage'],
                ['route' => 'admin.categories.index', 'icon' => 'bi-tags', 'label' => 'Categories', 'perm' => 'categories.manage'],
                ['route' => 'admin.ingredients.index', 'icon' => 'bi-basket', 'label' => 'Ingredients', 'perm' => 'ingredients.manage'],
                ['route' => 'admin.recipes.index', 'icon' => 'bi-journal-text', 'label' => 'Recipes', 'perm' => 'recipes.manage'],
                ['route' => 'admin.inventory.index', 'icon' => 'bi-box-seam', 'label' => 'Inventory', 'perm' => 'inventory.manage'],
                ['route' => 'admin.tables.index', 'icon' => 'bi-qr-code', 'label' => 'Tables and QR Codes', 'perm' => 'tables.manage'],
                ['route' => 'admin.reports.index', 'icon' => 'bi-bar-chart-line', 'label' => 'Reports', 'perm' => 'reports.view'],
                ['route' => 'admin.settings.index', 'icon' => 'bi-gear', 'label' => 'Settings', 'perm' => 'settings.manage'],
                ['route' => 'admin.users.index', 'icon' => 'bi-people', 'label' => 'User Management', 'perm' => 'users.manage'],
            ];
        @endphp

        <nav class="nav flex-column gap-1 flex-grow-1">
            @foreach($nav as $item)
                @if($u && $u->hasPermission($item['perm']))
                    <a href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}"
                       class="nav-link d-flex align-items-center gap-2 {{ request()->routeIs($item['route'] . '*') ? 'active' : '' }}">
                        <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="border-top border-secondary-subtle pt-3 mt-3 small">
            <div class="px-2 mb-2">
                <div class="fw-semibold">{{ $u?->name }}</div>
                <div class="opacity-75" style="font-size:.75rem;">{{ $u?->role?->name }}</div>
            </div>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm w-100">
                    <i class="bi bi-box-arrow-right me-1"></i> Sign Out
                </button>
            </form>
        </div>
    </aside>

    <div class="admin-main d-flex flex-column">
        <header class="bg-white border-bottom px-3 py-2 d-flex align-items-center justify-content-between no-print">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="h5 fw-bold mb-0">@yield('page_title', 'Dashboard')</h1>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('customer.menu') }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Customer Menu
                </a>
            </div>
        </header>

        <main class="p-3 p-md-4 flex-grow-1">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show no-print" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger no-print">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<div class="offcanvas offcanvas-start bg-dark text-white no-print" tabindex="-1" id="mobileSidebar">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title">Roast &amp; Bean POS</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <nav class="nav flex-column gap-1">
            @foreach($nav as $item)
                @if($u && $u->hasPermission($item['perm']))
                    <a href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}" class="nav-link text-white">
                        <i class="bi {{ $item['icon'] }} me-2"></i>{{ $item['label'] }}
                    </a>
                @endif
            @endforeach
        </nav>
    </div>
</div>

@stack('scripts')
</body>
</html>
