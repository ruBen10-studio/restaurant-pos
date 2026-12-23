<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\ShopSetting;
use Illuminate\Http\Request;

class ModifierController extends Controller
{
    public function index()
    {
        $groups = ModifierGroup::with(['options' => fn ($q) => $q->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        return view('admin.modifiers.index', [
            'groups' => $groups,
            'currency' => ShopSetting::getValue('currency_symbol', '₱'),
        ]);
    }

    public function storeOption(Request $request, ModifierGroup $group)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'price_adjustment' => ['required', 'numeric', 'min:0', 'max:9999.99'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $option = $group->options()->create([
            'name' => trim($validated['name']),
            'price_adjustment' => $validated['price_adjustment'],
            'is_active' => true,
            'is_default' => false,
            'sort_order' => (int) ($validated['sort_order'] ?? ($group->options()->count() + 1)),
        ]);

        ActivityLog::record('modifier_option.created', $option, ['group' => $group->name, 'name' => $option->name]);

        return back()->with('success', "Option \"{$option->name}\" added to {$group->name}.");
    }

    public function updateOption(Request $request, ModifierOption $option)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'price_adjustment' => ['required', 'numeric', 'min:0', 'max:9999.99'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $option->update([
            'name' => trim($validated['name']),
            'price_adjustment' => $validated['price_adjustment'],
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) ($validated['sort_order'] ?? $option->sort_order),
        ]);

        ActivityLog::record('modifier_option.updated', $option, ['price' => $option->price_adjustment]);

        return back()->with('success', "Option \"{$option->name}\" updated.");
    }
}
