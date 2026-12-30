<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockTransaction extends Model
{
    protected $fillable = [
        'product_id', 'type', 'quantity_delta', 'balance_before',
        'balance_after', 'reference_type', 'note',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
