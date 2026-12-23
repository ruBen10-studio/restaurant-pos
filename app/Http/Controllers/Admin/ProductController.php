<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Allergen;
use App\Models\Category;
use App\Models\ModifierGroup;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShopSetting;
use App\Services\SampleProductImageGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $categoryId = $request->integer('category_id') ?: null;
        $search = trim($request->string('q')->toString());
        $showArchived = $request->boolean('archived');

        $query = Product::with(['category', 'variants', 'directAllergens'])
            ->when($showArchived, fn ($q) => $q->whereNotNull('archived_at'), fn ($q) => $q->whereNull('archived_at'))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('sort_order')
            ->orderBy('name');

        return view('admin.products.index', [
            'products' => $query->paginate(20)->withQueryString(),
            'categories' => Category::orderBy('sort_order')->get(),
            'currency' => ShopSetting::getValue('currency_symbol', '₱'),
            'categoryId' => $categoryId,
            'search' => $search,
            'showArchived' => $showArchived,
        ]);
    }

    public function create()
    {
        return view('admin.products.form', [
            'product' => new Product(['is_available' => true, 'allow_customization' => true]),
            'categories' => Category::orderBy('sort_order')->get(),
            'modifierGroups' => ModifierGroup::with('options')->orderBy('sort_order')->get(),
            'allergens' => Allergen::orderBy('name')->get(),
            'currency' => ShopSetting::getValue('currency_symbol', '₱'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateProduct($request);

        $product = DB::transaction(function () use ($request, $validated) {
            $product = Product::create([
                'category_id' => $validated['category_id'],
                'name' => trim($validated['name']),
                'slug' => $this->uniqueSlug($validated['name']),
                'description' => $validated['description'] ?? null,
                'base_price' => $validated['base_price'],
                'is_available' => $request->boolean('is_available'),
                'is_sold_out' => $request->boolean('is_sold_out'),
                'is_featured' => $request->boolean('is_featured'),
                'allow_customization' => $request->boolean('allow_customization'),
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
            ]);

            if ($request->hasFile('image')) {
                $path = $request->file('image')->store('products', 'public');
                $product->update(['image_path' => $path, 'image_source' => 'admin-upload']);
            } else {
                $product->load('category');
                $product->update([
                    'image_path' => SampleProductImageGenerator::generateForProduct($product),
                    'image_source' => 'local-curated-svg',
                ]);
            }

            $this->syncRelations($product, $request, $validated);
            ActivityLog::record('product.created', $product, ['name' => $product->name]);

            return $product;
        });

        return redirect()->route('admin.products.edit', $product)
            ->with('success', "Product \"{$product->name}\" created.");
    }

    public function edit(Product $product)
    {
        $product->load(['variants', 'modifierGroups', 'directAllergens']);

        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::orderBy('sort_order')->get(),
            'modifierGroups' => ModifierGroup::with('options')->orderBy('sort_order')->get(),
            'allergens' => Allergen::orderBy('name')->get(),
            'currency' => ShopSetting::getValue('currency_symbol', '₱'),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $validated = $this->validateProduct($request);

        DB::transaction(function () use ($request, $validated, $product) {
            $data = [
                'category_id' => $validated['category_id'],
                'name' => trim($validated['name']),
                'slug' => $this->uniqueSlug($validated['name'], $product->id),
                'description' => $validated['description'] ?? null,
                'base_price' => $validated['base_price'],
                'is_available' => $request->boolean('is_available'),
                'is_sold_out' => $request->boolean('is_sold_out'),
                'is_featured' => $request->boolean('is_featured'),
                'allow_customization' => $request->boolean('allow_customization'),
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
            ];

            if ($request->hasFile('image')) {
                if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
                    Storage::disk('public')->delete($product->image_path);
                }
                $data['image_path'] = $request->file('image')->store('products', 'public');
                $data['image_source'] = 'admin-upload';
            }

            $product->update($data);
            $this->syncRelations($product, $request, $validated);
            ActivityLog::record('product.updated', $product, ['name' => $product->name]);
        });

        return back()->with('success', "Product \"{$product->name}\" updated.");
    }

    public function toggleSoldOut(Product $product)
    {
        $product->update(['is_sold_out' => ! $product->is_sold_out]);
        ActivityLog::record('product.sold_out_toggled', $product, ['is_sold_out' => $product->is_sold_out]);

        return back()->with('success', "\"{$product->name}\" marked as " . ($product->is_sold_out ? 'sold out' : 'in stock') . '.');
    }

    public function toggleArchive(Product $product)
    {
        $archived = $product->archived_at === null;
        $product->update([
            'archived_at' => $archived ? now() : null,
            'is_available' => $archived ? false : true,
        ]);
        ActivityLog::record($archived ? 'product.archived' : 'product.restored', $product);

        return back()->with('success', "\"{$product->name}\" " . ($archived ? 'archived' : 'restored') . '.');
    }

    private function validateProduct(Request $request): array
    {
        return $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:1000'],
            'base_price' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            // Disallow SVG uploads to prevent stored XSS; only raster image formats are permitted.
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'modifier_group_ids' => ['nullable', 'array'],
            'modifier_group_ids.*' => ['integer', 'exists:modifier_groups,id'],
            'allergen_ids' => ['nullable', 'array'],
            'allergen_ids.*' => ['integer', 'exists:allergens,id'],
            'variants' => ['nullable', 'array'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.name' => ['nullable', 'string', 'max:80'],
            'variants.*.size_code' => ['nullable', 'string', 'max:30'],
            'variants.*.price_adjustment' => ['nullable', 'numeric', 'min:-9999', 'max:9999'],
            'variants.*.is_default' => ['nullable'],
            'variants.*.is_active' => ['nullable'],
        ]);
    }

    private function syncRelations(Product $product, Request $request, array $validated): void
    {
        $groupIds = $validated['modifier_group_ids'] ?? [];
        $syncGroups = [];
        foreach (array_values($groupIds) as $index => $groupId) {
            $syncGroups[$groupId] = ['sort_order' => $index + 1];
        }
        $product->modifierGroups()->sync($syncGroups);
        $product->directAllergens()->sync($validated['allergen_ids'] ?? []);

        if ($request->has('variants')) {
            $keptIds = [];
            $sort = 1;
            foreach ($validated['variants'] ?? [] as $row) {
                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $data = [
                    'name' => $name,
                    'size_code' => ! empty($row['size_code']) ? strtoupper(trim($row['size_code'])) : null,
                    'price_adjustment' => (float) ($row['price_adjustment'] ?? 0),
                    'is_default' => ! empty($row['is_default']),
                    'is_active' => ! empty($row['is_active']),
                    'sort_order' => $sort++,
                ];

                if (! empty($row['id'])) {
                    $variant = ProductVariant::where('product_id', $product->id)->find($row['id']);
                    if ($variant) {
                        $variant->update($data);
                        $keptIds[] = $variant->id;
                        continue;
                    }
                }

                $created = $product->variants()->create($data);
                $keptIds[] = $created->id;
            }

            if (! empty($keptIds)) {
                $product->variants()->whereNotIn('id', $keptIds)->delete();
            }
        }
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $i = 1;

        while (Product::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
