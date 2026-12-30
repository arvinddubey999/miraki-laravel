<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    protected $fillable = [
        'badge_text', 'title', 'subtitle', 'image_url', 'cta_label',
        'cta_href', 'placement', 'sort_order', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];
}
