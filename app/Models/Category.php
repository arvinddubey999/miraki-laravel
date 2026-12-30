<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'image_url', 'sort_order', 'is_active', 'is_featured'];

    protected $casts = [
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
    ];

    public function products()
    {
        return $this->hasMany(Product::class)->orderBy('sort_order')->latest();
    }

    public function getDisplayImageAttribute(): string
    {
        $url = trim((string) ($this->image_url ?? ''));
        $isLegacy = $url === '' || ($this->slug !== 'mangalsutra' && str_contains(strtolower($url), 'mangalsutra'));
        if (!$isLegacy) {
            return $url;
        }
        $defaults = [
            'mangalsutra' => '/images/product-classic-mangalsutra.jpg',
            'necklaces' => '/images/categories/necklaces.jpg',
            'earrings' => '/images/categories/earrings.jpg',
            'rings' => '/images/categories/rings.jpg',
            'bangles-bracelets' => '/images/categories/bangles.jpg',
            'gold-jewellery' => '/images/categories/necklaces.jpg',
            'diamond-jewellery' => '/images/categories/rings.jpg',
            'pendants' => '/images/product-rosegold-mangalsutra.jpg',
        ];
        return $defaults[$this->slug] ?? '/images/categories/necklaces.jpg';
    }
}
