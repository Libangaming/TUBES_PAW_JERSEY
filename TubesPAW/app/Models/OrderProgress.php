<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderProgress extends Model
{
    protected $table = 'order_progresses';

    protected $fillable = [
        'order_id',
        'stage_code',
        'stage_label',
        'stage_step',
        'sample_confirmed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'stage_step' => 'integer',
            'sample_confirmed_at' => 'datetime',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
