<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderCheckout extends Model
{
    protected $fillable = [
        'order_id',
        'recipient_name',
        'whatsapp_number',
        'shipping_address',
        'courier_name',
        'tracking_number',
        'shipped_at',
    ];

    protected function casts(): array
    {
        return [
            'shipped_at' => 'datetime',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
