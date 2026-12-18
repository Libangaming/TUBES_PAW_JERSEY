<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderCustomDesign extends Model
{
    protected $fillable = [
        'order_id',
        'custom_design_template_id',
        'sport',
        'jersey_type',
        'sleeve_type',
        'fit_type',
        'team_name',
        'base_color',
        'player_name',
        'player_number',
        'custom_size',
        'custom_qty',
        'custom_description',
        'uploaded_design_path',
        'player_list_path',
        'revision_notes',
        'revision_count',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function template()
    {
        return $this->belongsTo(CustomDesignTemplate::class, 'custom_design_template_id');
    }
}
