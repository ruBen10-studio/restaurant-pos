<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductRecipe;
use Illuminate\Http\Request;

class RecipeController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with(['category', 'variants'])
            ->whereNull('archived_at')
            ->orderBy('name')
            ->get();

        $selectedProductId = $request->integer('product_id') ?: $products->first()?->id;
        $selectedProduct = $selectedProductId
            ? Product::with(['variants', 'recipes.ingredient', 'recipes.variant'])->find($selectedProductId)
            : null;

        return view('admin.recipes.index', [
            'products' => $products,
            'selectedProduct' => $selectedProduct,
            'ingredients' => Ingredient::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'ingredient_id' => ['required', 'integer', 'exists:ingredients,id'],
            'quantity' => ['required', 'numeric', 'min:0.001', 'max:99999'],
            'is_removable' => ['nullable', 'boolean'],
        ]);

        $recipe = ProductRecipe::updateOrCreate(
            [
                'product_id' => $validated['product_id'],
                'product_variant_id' => ! empty($validated['product_variant_id']) ? $validated['product_variant_id'] : null,
                'ingredient_id' => $validated['ingredient_id'],
            ],
            [
                'quantity' => $validated['quantity'],
                'is_removable' => $request->boolean('is_removable'),
            ]
        );

        ActivityLog::record('recipe.saved', $recipe, [
            'product_id' => $recipe->product_id,
            'ingredient_id' => $recipe->ingredient_id,
            'quantity' => $recipe->quantity,
        ]);

        return redirect()->route('admin.recipes.index', ['product_id' => $validated['product_id']])
            ->with('success', 'Recipe ingredient saved.');
    }

    public function destroy(ProductRecipe $recipe)
    {
        $productId = $recipe->product_id;
        ActivityLog::record('recipe.deleted', $recipe, [
            'product_id' => $productId,
            'ingredient_id' => $recipe->ingredient_id,
        ]);
        $recipe->delete();

        return redirect()->route('admin.recipes.index', ['product_id' => $productId])
            ->with('success', 'Recipe ingredient removed.');
    }
}
