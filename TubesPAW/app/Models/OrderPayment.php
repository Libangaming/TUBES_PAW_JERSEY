<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderPayment extends Model
{
    protected $fillable = [
        'order_id',
        'payment_method',
        'payment_scheme',
        'payment_status',
        'paid_amount',
        'remaining_amount',
        'payment_proof_path',
        'final_proof_path',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'paid_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function isPaidInFull(): bool
    {
        return $this->payment_status === 'paid_in_full';
    }
}
