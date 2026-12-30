<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = [
        'code', 'description', 'discount_type', 'discount_value', 'min_order_value',
        'max_discount_amt', 'usage_limit', 'used_count', 'valid_until', 'is_active',
    ];

    protected $casts = [
        'discount_value' => 'float',
        'min_order_value' => 'float',
        'max_discount_amt' => 'float',
        'valid_until' => 'datetime',
        'is_active' => 'boolean',
    ];
}
