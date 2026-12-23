# Roast & Bean — QR Coffee Shop Ordering & Management System

A Laravel 12 web-based QR Coffee Shop Ordering and Management System featuring an account-free mobile-first customer ordering interface and a role-protected Admin, Kitchen Display (KDS), Recipe Inventory, and Reporting dashboard.

## Features

- **Customer QR Ordering (No Login Required):**
  - General shop QR and table-specific QR codes (`/qr/{token}`).
  - Mobile-first menu with category pills, search, local product photography, and allergen indicators.
  - Drink customization modal (size, temperature, sugar level, milk substitutions, add-ons, removable ingredients) with cross-contact allergy warnings.
  - Server-authoritative pricing, idempotent checkout, atomic ingredient stock reservation, and cryptographic token-based order tracking (`/order/{tracking_token}`).
- **Admin & Staff Management (`/admin`):**
  - Role-based access control (`admin`, `manager`, `barista`) with permission middleware and activity logging.
  - Real-database Dashboard distinguishing unpaid order value from collected revenue (`₱0.00`).
  - Live-polling Order Management with optional sound alerts and `58mm` / `80mm` thermal receipt printing (`PAYMENT STATUS: UNPAID`).
  - Tablet-friendly Kitchen Display System (KDS).
  - Product, Category, Size Variant, Modifier Pricing, and Local SVG QR Table Management.
  - Recipe-based Ingredient & Inventory tracking (`received`, `reserved`, `consumed`, `released`, `adjustment`, `spoilage`, `wastage`).
  - Daily, Weekly, Monthly, and Custom Date Range Reports with printable layout and formula-safe CSV export.

## Local Installation (XAMPP / Laragon on Windows)

1. **Prerequisites:** PHP 8.2+ (with `zip`, `pdo_mysql`/`pdo_sqlite`, `mbstring`, `openssl`), Composer, Node.js 20+ & npm, and MySQL/MariaDB (or SQLite for quick local runs).
2. **Install dependencies:**
   ```bash
   composer install
   npm install
   npm run build
   ```
3. **Environment configuration:**
   - Copy `.env.example` to `.env`: `cp .env.example .env`
   - Generate app key: `php artisan key:generate`
   - Link public storage: `php artisan storage:link`
   - Never commit `.env` to GitHub.
4. **Database setup & seeding:**
   ```bash
   php artisan migrate --seed
   ```
   This seeds 4 categories, 28 sample coffee/pastry/add-on products (with local SVG visuals in `storage/app/public/products/`), 23 ingredients, 153 size-aware recipes, 7 QR tables, and default staff accounts.

## Creating an Admin Account

For security, no default passwords are documented in this repository.

- **Local Development:** Set `SEED_ADMIN_EMAIL` and `SEED_ADMIN_PASSWORD` in your local `.env` before running `php artisan migrate --seed`, or create a staff user via `php artisan tinker`:
  ```php
  App\Models\User::create([
      'name' => 'Shop Admin',
      'email' => 'admin@example.com',
      'password' => Illuminate\Support\Facades\Hash::make('your-strong-password'),
      'role_id' => App\Models\Role::where('slug', 'admin')->first()->id,
      'is_active' => true,
  ]);
  ```
- **Production:** Never run development seeders with default credentials in production. Create your admin account directly via `tinker` or the User Management screen after initial setup.

## Running Automated Tests

```bash
php artisan test
```

## Security & Cloud Deployment Checklist

- Set `APP_ENV=production` and `APP_DEBUG=false` in the hosting environment's secret manager (never commit `.env`).
- Enforce HTTPS (`APP_URL=https://...`, `SESSION_SECURE_COOKIE=true`).
- Point the web server document root strictly to Laravel's `public/` directory (never expose `.env`, `vendor/`, `storage/`, or `.git/`).
- Ensure `storage/` and `bootstrap/cache/` are writable by the web server user.
- Run `composer audit` and `npm audit` before each release.
