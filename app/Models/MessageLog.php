<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageLog extends Model
{
    protected $fillable = [
        'channel', 'recipient', 'customer_name', 'event_type',
        'subject', 'body', 'status', 'reference_id',
    ];
}
