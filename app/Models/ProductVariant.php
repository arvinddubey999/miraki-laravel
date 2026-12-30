<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    protected $fillable = ['product_id', 'sku', 'barcode', 'label', 'size', 'finish', 'price_delta', 'stock_qty', 'is_active'];

    protected $casts = ['price_delta' => 'float', 'is_active' => 'boolean'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
