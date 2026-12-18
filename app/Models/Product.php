<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'image_path',
        'image_source',
        'base_price',
        'is_available',
        'is_sold_out',
        'is_featured',
        'allow_customization',
        'sort_order',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'is_available' => 'boolean',
            'is_sold_out' => 'boolean',
            'is_featured' => 'boolean',
            'allow_customization' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order');
    }

    public function modifierGroups(): BelongsToMany
    {
        return $this->belongsToMany(ModifierGroup::class, 'product_modifier_group')
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(ProductRecipe::class);
    }

    public function directAllergens(): BelongsToMany
    {
        return $this->belongsToMany(Allergen::class, 'product_allergen');
    }

    /**
     * Collect all allergens from both direct product tags and recipe ingredients.
     */
    public function allAllergens(): Collection
    {
        $direct = $this->directAllergens;
        $fromRecipes = $this->recipes->flatMap(fn ($r) => $r->ingredient?->allergens ?? collect());

        return $direct->merge($fromRecipes)->unique('id')->values();
    }

    public function scopeActive($query)
    {
        return $query->whereNull('archived_at')->where('is_available', true);
    }
}
