<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromoOffer extends Model
{
    protected $fillable = [
        'title', 'badge_label', 'buy_qty', 'get_qty', 'target_category_slug', 'is_active', 'sort_order',
    ];

    protected $casts = ['is_active' => 'boolean'];
}
