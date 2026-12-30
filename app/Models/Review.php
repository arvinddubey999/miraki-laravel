<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = [
        'product_id', 'user_id', 'author_name', 'rating', 'title',
        'comment', 'is_verified', 'is_approved', 'admin_added',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'is_approved' => 'boolean',
        'admin_added' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
