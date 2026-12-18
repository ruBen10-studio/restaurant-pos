---
name: Coffee Shop QR Ordering & POS
description: Warm editorial coffee-shop aesthetic for customers; crisp high-contrast operational clarity for baristas and admins.
colors:
  bg: "#FAF6F1"
  surface: "#FFFFFF"
  surface-muted: "#F3ECE3"
  ink: "#1E1714"
  text-muted: "#6B5D54"
  accent: "#8B4A2B"
  accent-hover: "#6F391F"
  gold: "#C68B3C"
  border: "rgba(30, 23, 20, 0.12)"
  success: "#1E6F4E"
  warning: "#B45309"
  danger: "#B42318"
typography:
  display:
    fontFamily: "'Fraunces', Georgia, serif"
    fontWeight: 600
  body:
    fontFamily: "'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif"
    fontSize: "15px"
    lineHeight: 1.5
  mono:
    fontFamily: "ui-monospace, 'SFMono-Regular', Consolas, monospace"
layout:
  customer: "Mobile-first single-column menu with sticky category pills, product cards, customization drawer/modal, and sticky cart bar"
  admin: "Responsive 260px sidebar + clean workspace cards, real-time order queue, KDS tablet grid, and 58mm/80mm print stylesheets"
---

# Design System

## Customer Interface
- Warm cream canvas (`#FAF6F1`) with crisp white product cards (`#FFFFFF`), roasted espresso ink (`#1E1714`), and terracotta/roast accent (`#8B4A2B`).
- Clear `₱` currency formatting, explicit allergen badges, and high-visibility cross-contact disclaimer on customization/checkout.

## Admin & Kitchen Display
- Neutral high-contrast surfaces, color-coded status pills (`Pending`, `Confirmed`, `Preparing`, `Ready for Pickup`, `Completed`, `Cancelled`), and unmistakable allergy alert banners.
- Dedicated `@media print` stylesheets for `58mm` and `80mm` thermal receipts.
