<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ingredient extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'unit',
        'current_stock',
        'reserved_stock',
        'minimum_stock',
        'cost_per_unit',
        'supplier_name',
        'supplier_contact',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'current_stock' => 'decimal:3',
            'reserved_stock' => 'decimal:3',
            'minimum_stock' => 'decimal:3',
            'cost_per_unit' => 'decimal:4',
            'is_available' => 'boolean',
        ];
    }

    public function allergens(): BelongsToMany
    {
        return $this->belongsToMany(Allergen::class, 'ingredient_allergen');
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(ProductRecipe::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class)->latest();
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(StockReservation::class);
    }

    public function getAvailableStockAttribute(): float
    {
        return max(0, (float) $this->current_stock - (float) $this->reserved_stock);
    }

    public function isLowStock(): bool
    {
        return (float) $this->current_stock <= (float) $this->minimum_stock;
    }
}
