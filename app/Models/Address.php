<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    protected $fillable = [
        'user_id', 'label', 'full_name', 'phone', 'line1', 'line2',
        'landmark', 'city', 'state', 'state_code', 'pincode', 'country', 'is_default',
    ];

    protected $casts = ['is_default' => 'boolean'];
}
