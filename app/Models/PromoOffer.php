<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromoOffer extends Model
{
    protected $fillable = [
        'title', 'badge_label', 'buy_qty', 'get_qty', 'scope', 'target_category_slug', 'show_header_badge', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'show_header_badge' => 'boolean',
    ];
}
