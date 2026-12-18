<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CafeTable extends Model
{
    protected $fillable = [
        'name',
        'table_number',
        'qr_token',
        'is_general_shop',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_general_shop' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
