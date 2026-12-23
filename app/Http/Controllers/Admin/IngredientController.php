<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Allergen;
use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use App\Models\ShopSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class IngredientController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->string('q')->toString());
        $lowOnly = $request->boolean('low');

        $ingredients = Ingredient::with('allergens')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($lowOnly, fn ($q) => $q->whereColumn('current_stock', '<=', 'minimum_stock'))
            ->orderBy('name')
            ->get();

        return view('admin.ingredients.index', [
            'ingredients' => $ingredients,
            'allergens' => Allergen::orderBy('name')->get(),
            'currency' => ShopSetting::getValue('currency_symbol', '₱'),
            'search' => $search,
            'lowOnly' => $lowOnly,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'unit' => ['required', 'string', 'in:g,ml,pcs'],
            'current_stock' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'minimum_stock' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'cost_per_unit' => ['required', 'numeric', 'min:0', 'max:99999'],
            'supplier_name' => ['nullable', 'string', 'max:140'],
            'supplier_contact' => ['nullable', 'string', 'max:140'],
            'allergen_ids' => ['nullable', 'array'],
            'allergen_ids.*' => ['integer', 'exists:allergens,id'],
        ]);

        $ingredient = DB::transaction(function () use ($request, $validated) {
            $slug = $this->uniqueSlug($validated['name']);
            $ingredient = Ingredient::create([
                'name' => trim($validated['name']),
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
                'unit' => $validated['unit'],
                'current_stock' => $validated['current_stock'],
                'reserved_stock' => 0,
                'minimum_stock' => $validated['minimum_stock'],
                'cost_per_unit' => $validated['cost_per_unit'],
                'supplier_name' => $validated['supplier_name'] ?? null,
                'supplier_contact' => $validated['supplier_contact'] ?? null,
                'is_available' => $request->boolean('is_available', true),
            ]);

            $ingredient->allergens()->sync($validated['allergen_ids'] ?? []);

            if ((float) $ingredient->current_stock > 0) {
                InventoryTransaction::create([
                    'ingredient_id' => $ingredient->id,
                    'user_id' => auth()->id(),
                    'type' => 'received',
                    'quantity_change' => (float) $ingredient->current_stock,
                    'balance_after' => (float) $ingredient->current_stock,
                    'notes' => 'Initial stock on ingredient creation',
                ]);
            }

            ActivityLog::record('ingredient.created', $ingredient, ['name' => $ingredient->name]);

            return $ingredient;
        });

        return back()->with('success', "Ingredient \"{$ingredient->name}\" created.");
    }

    public function update(Request $request, Ingredient $ingredient)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('ingredients', 'name')->ignore($ingredient->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'unit' => ['required', 'string', 'in:g,ml,pcs'],
            'minimum_stock' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'cost_per_unit' => ['required', 'numeric', 'min:0', 'max:99999'],
            'supplier_name' => ['nullable', 'string', 'max:140'],
            'supplier_contact' => ['nullable', 'string', 'max:140'],
            'allergen_ids' => ['nullable', 'array'],
            'allergen_ids.*' => ['integer', 'exists:allergens,id'],
        ]);

        $ingredient->update([
            'name' => trim($validated['name']),
            'slug' => $this->uniqueSlug($validated['name'], $ingredient->id),
            'description' => $validated['description'] ?? null,
            'unit' => $validated['unit'],
            'minimum_stock' => $validated['minimum_stock'],
            'cost_per_unit' => $validated['cost_per_unit'],
            'supplier_name' => $validated['supplier_name'] ?? null,
            'supplier_contact' => $validated['supplier_contact'] ?? null,
            'is_available' => $request->boolean('is_available'),
        ]);

        $ingredient->allergens()->sync($validated['allergen_ids'] ?? []);
        ActivityLog::record('ingredient.updated', $ingredient, ['name' => $ingredient->name]);

        return back()->with('success', "Ingredient \"{$ingredient->name}\" updated.");
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'ingredient';
        $slug = $base;
        $i = 1;

        while (Ingredient::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
