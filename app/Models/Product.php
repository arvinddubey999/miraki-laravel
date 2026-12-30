<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'sku', 'barcode', 'sr_no', 'sort_order', 'name', 'slug', 'short_desc', 'description',
        'video_url', 'category_id', 'tags', 'material_text', 'metal_type', 'purity', 'mrp',
        'selling_price', 'discount_percent', 'gst_percent', 'hsn_code', 'stock_qty',
        'low_stock_threshold', 'is_featured', 'is_best_seller', 'is_new_arrival', 'is_trending',
        'is_active', 'meta_title', 'meta_description',
    ];

    // PRIVACY RULE: Secret internal `sr_no` code is NEVER serialized to storefront JSON/API!
    protected $hidden = ['sr_no'];

    protected $casts = [
        'tags' => 'array',
        'mrp' => 'float',
        'selling_price' => 'float',
        'discount_percent' => 'float',
        'gst_percent' => 'float',
        'is_featured' => 'boolean',
        'is_best_seller' => 'boolean',
        'is_new_arrival' => 'boolean',
        'is_trending' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id');
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class)->where('is_approved', true)->latest();
    }

    public function allReviews()
    {
        return $this->hasMany(Review::class)->latest();
    }

    public function stockTransactions()
    {
        return $this->hasMany(StockTransaction::class)->latest();
    }

    public function getVendorCodeAttribute(): string
    {
        $parts = explode('-', strtoupper((string) $this->sku));
        return count($parts) >= 3 ? $parts[1] : 'GEN';
    }

    public function getPrimaryImageAttribute(): string
    {
        $img = $this->relationLoaded('images') ? $this->images->first() : $this->images()->first();
        if ($img && trim((string) $img->url) !== '') {
            return $img->url;
        }
        return self::noImageSvg($this->category?->name ?? 'MIRAKI JEWELS');
    }

    public static function noImageSvg(string $label = 'MIRAKI JEWELS'): string
    {
        $safe = strtoupper(substr(preg_replace('/[<>&"\']/', '', $label), 0, 24));
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 600" width="600" height="600">'
            . '<rect width="600" height="600" fill="#F7F3EC"/>'
            . '<rect x="28" y="28" width="544" height="544" rx="24" fill="none" stroke="#DFC99B" stroke-width="2" stroke-dasharray="8 8"/>'
            . '<g transform="translate(300,252)" fill="none" stroke="#B59352" stroke-width="2.5" stroke-linejoin="round">'
            . '<polygon points="0,-46 38,-14 24,42 -24,42 -38,-14" fill="#EFE4CC" fill-opacity="0.55"/>'
            . '<line x1="-38" y1="-14" x2="38" y2="-14"/></g>'
            . '<text x="300" y="346" text-anchor="middle" font-family="Georgia, serif" font-size="24" font-weight="600" letter-spacing="3" fill="#1C1D21">NO IMAGE</text>'
            . '<text x="300" y="380" text-anchor="middle" font-family="Arial, sans-serif" font-size="13" font-weight="700" letter-spacing="3.5" fill="#9A7D43">' . $safe . '</text>'
            . '<text x="300" y="408" text-anchor="middle" font-family="Arial, sans-serif" font-size="11" letter-spacing="1.5" fill="#7D725D">PHOTO COMING SOON</text>'
            . '</svg>';
        return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
    }
}
