<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomDesign extends Model
{
    protected $fillable = [
        'order_code', 'user_id', 'customer_whatsapp', 'custom_design_template_id',
        'sport', 'jersey_type', 'team_name', 'base_color',
        'player_name', 'player_number', 'uploaded_design_path',
        'size', 'quantity', 'fit', 'additional_notes',
        'unit_price', 'estimated_total',
        'payment_scheme', 'payment_status', 'dp_amount', 'remaining_amount',
        'dp_proof_path', 'final_proof_path',
        'status', 'revision_notes', 'revision_count',
        'production_progress', 'courier_name', 'tracking_number', 'admin_notes',
    ];

    public function template()
    {
        return $this->belongsTo(CustomDesignTemplate::class, 'custom_design_template_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getFormattedWhatsappAttribute(): string
    {
        $phone = preg_replace('/[^0-9]/', '', $this->customer_whatsapp);
        if (str_starts_with($phone, '0')) {
            return '62' . substr($phone, 1);
        }
        return $phone;
    }
}