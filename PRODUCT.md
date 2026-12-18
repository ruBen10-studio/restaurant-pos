# Product

<!-- impeccable:product-schema 1 -->

## Platform

web (mobile-first customer QR ordering + desktop/tablet admin, KDS, and thermal receipt printing)

## Users

1. **Walk-in & Table Customers:** Scan a shop or table QR code on their phone, browse coffee/pastry categories, customize drinks (size, temperature, sugar, milk, add-ons, removable ingredients), declare allergies, and submit orders without creating an account.
2. **Baristas & Kitchen Staff:** Monitor incoming orders on the Kitchen Display System (KDS), read prominent allergy warnings and custom recipes, and advance preparation statuses.
3. **Shop Managers & Admins:** Manage products, categories, customization rules, recipe-based ingredient inventory, table QR codes, thermal receipts (58mm/80mm), reports, and staff permissions.

## Product Purpose

Deliver a fast, account-free QR ordering experience for customers paired with accurate recipe-driven inventory reservation, clear kitchen visibility, and auditable admin controls—all priced in Philippine Pesos (₱) with server-verified totals and unpaid order tracking until future payment integration.

## Capabilities and Constraints

- No customer login or registration required; orders are tracked via unpredictable cryptographic tokens.
- All prices, customization surcharges, and ingredient reservations are calculated and enforced server-side inside database transactions.
- Payment processing is intentionally excluded in this phase; all orders carry `UNPAID` payment status and receipts clearly state `UNPAID`.
- Allergy cross-contact warnings are displayed to customers and highlighted prominently on admin and kitchen order views.

## Product Principles

1. **Mobile-first speed for customers:** Reaching a customized drink in the cart should take minimal taps, with clear pricing and allergen visibility.
2. **Kitchen clarity over ornament:** Admin and KDS screens prioritize order accuracy, allergy visibility, and status speed over decorative chrome.
3. **Server truth:** Never trust browser-submitted prices or stock math; preserve historical order snapshots even when menu items change.
4. **WCAG 2.1 AA baseline:** High-contrast typography, keyboard navigation, and clear focus states across both customer and staff interfaces.
