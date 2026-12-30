<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'order_number', 'invoice_number', 'channel', 'user_id', 'customer_name', 'customer_phone',
        'customer_email', 'customer_gstin', 'shipping_address', 'status', 'payment_status',
        'payment_method', 'gateway_order_id', 'gateway_payment_id', 'subtotal', 'discount_amount',
        'coupon_code', 'promo_notes', 'taxable_amount', 'cgst_amount', 'sgst_amount', 'igst_amount',
        'total_tax_amount', 'shipping_amount', 'round_off', 'grand_total', 'courier_name',
        'tracking_number', 'tracking_url', 'estimated_delivery', 'shipped_at', 'delivered_at', 'notes',
    ];

    protected $casts = [
        'shipping_address' => 'array',
        'subtotal' => 'float',
        'discount_amount' => 'float',
        'taxable_amount' => 'float',
        'cgst_amount' => 'float',
        'sgst_amount' => 'float',
        'igst_amount' => 'float',
        'total_tax_amount' => 'float',
        'shipping_amount' => 'float',
        'round_off' => 'float',
        'grand_total' => 'float',
        'estimated_delivery' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistory()
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }
}
