<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->string('type')->toString();
        $ingredientId = $request->integer('ingredient_id') ?: null;

        $ingredients = Ingredient::orderBy('name')->get();
        $lowStockCount = $ingredients->filter(fn ($i) => $i->isLowStock())->count();

        $transactions = InventoryTransaction::with(['ingredient', 'user', 'order'])
            ->when($type !== '', fn ($q) => $q->where('type', $type))
            ->when($ingredientId, fn ($q) => $q->where('ingredient_id', $ingredientId))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.inventory.index', [
            'ingredients' => $ingredients,
            'lowStockCount' => $lowStockCount,
            'transactions' => $transactions,
            'activeType' => $type,
            'activeIngredientId' => $ingredientId,
        ]);
    }

    public function adjust(Request $request)
    {
        $validated = $request->validate([
            'ingredient_id' => ['required', 'integer', 'exists:ingredients,id'],
            'type' => ['required', 'string', 'in:received,adjustment,spoilage,wastage'],
            'quantity' => ['required', 'numeric', 'min:0.001', 'max:999999'],
            'direction' => ['nullable', 'string', 'in:add,subtract'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated) {
            $ingredient = Ingredient::lockForUpdate()->findOrFail($validated['ingredient_id']);
            $qty = (float) $validated['quantity'];
            $type = $validated['type'];

            $delta = match ($type) {
                'received' => $qty,
                'spoilage', 'wastage' => -$qty,
                'adjustment' => ($validated['direction'] ?? 'add') === 'subtract' ? -$qty : $qty,
            };

            $newStock = (float) $ingredient->current_stock + $delta;
            if ($newStock < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Cannot reduce {$ingredient->name} below 0 {$ingredient->unit}.",
                ]);
            }

            $ingredient->current_stock = $newStock;
            $ingredient->save();

            $tx = InventoryTransaction::create([
                'ingredient_id' => $ingredient->id,
                'user_id' => auth()->id(),
                'type' => $type,
                'quantity_change' => $delta,
                'balance_after' => $newStock,
                'notes' => $validated['notes'] ?? ucfirst($type) . ' recorded by staff',
            ]);

            ActivityLog::record('inventory.' . $type, $ingredient, [
                'delta' => $delta,
                'balance_after' => $newStock,
                'transaction_id' => $tx->id,
            ]);
        });

        return back()->with('success', 'Inventory movement recorded.');
    }
}
