<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReturnRequest extends Model
{
    protected $fillable = [
        'request_number', 'order_id', 'order_number', 'product_name', 'sku',
        'customer_name', 'customer_phone', 'customer_email', 'type', 'reason', 'status', 'admin_note',
    ];
}
