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
        'shipping_region',
        'shipping_is_outer_island',
        'shipping_surcharge',
        'shipping_estimate',
        'courier_name',
        'tracking_number',
        'shipped_at',
    ];

    protected function casts(): array
    {
        return [
            'shipping_is_outer_island' => 'boolean',
            'shipping_surcharge' => 'decimal:2',
            'shipped_at' => 'datetime',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
