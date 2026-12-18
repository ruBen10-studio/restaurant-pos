<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModifierIngredientUsage extends Model
{
    protected $fillable = [
        'modifier_option_id',
        'ingredient_id',
        'quantity',
        'replaces_base_ingredient_id',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
        ];
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(ModifierOption::class, 'modifier_option_id');
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function replacedIngredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class, 'replaces_base_ingredient_id');
    }
}
