<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Storage;

class SampleProductImageGenerator
{
    public static function generateForProduct(Product $product): string
    {
        $categorySlug = $product->category?->slug ?? 'coffee';
        [$bg, $accent, $icon] = match ($categorySlug) {
            'coffee' => ['#EFE5DA', '#6F391F', '☕'],
            'non-coffee' => ['#E8EFE8', '#2E6B4E', '🍵'],
            'pastries' => ['#F7EBDD', '#A65D2E', '🥐'],
            default => ['#F2ECE6', '#8B4A2B', '✨'],
        };

        $title = htmlspecialchars($product->name, ENT_QUOTES, 'UTF-8');
        $initials = htmlspecialchars(mb_strtoupper(mb_substr($product->name, 0, 2)), ENT_QUOTES, 'UTF-8');

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 480 360" width="480" height="360">
  <defs>
    <linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="{$bg}"/>
      <stop offset="100%" stop-color="#FAF6F1"/>
    </linearGradient>
  </defs>
  <rect width="480" height="360" fill="url(#g)"/>
  <circle cx="240" cy="155" r="78" fill="#FFFFFF" stroke="{$accent}" stroke-opacity="0.18" stroke-width="2"/>
  <circle cx="240" cy="155" r="58" fill="{$accent}" fill-opacity="0.10"/>
  <text x="240" y="168" text-anchor="middle" font-family="Georgia, serif" font-size="36" font-weight="600" fill="{$accent}">{$initials}</text>
  <text x="240" y="282" text-anchor="middle" font-family="Segoe UI, system-ui, sans-serif" font-size="20" font-weight="600" fill="#1E1714">{$title}</text>
</svg>
SVG;

        $path = "products/{$product->slug}.svg";
        Storage::disk('public')->put($path, $svg);

        return $path;
    }
}
