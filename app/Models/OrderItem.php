<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'product_name', 'sku', 'quantity', 'unit_price', 'discount_amount',
        'taxable_value', 'gst_percent', 'cgst_amount', 'sgst_amount', 'igst_amount', 'line_total',
        'image_url', 'is_free_gift',
    ];

    protected $casts = ['is_free_gift' => 'boolean'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
