<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'order_code', 'user_id', 'order_type', 'recipient_name', 'whatsapp_number',
        'shipping_address', 'city', 'shipping_cost', 'custom_design_template_id',
        'sport', 'jersey_type', 'team_name', 'base_color', 'player_name', 'player_number',
        'custom_size', 'custom_qty', 'custom_description', 'uploaded_design_path', 'player_list_path', 'revision_notes', 'revision_count',
        'subtotal', 'grand_total', 'payment_method', 'payment_scheme', 'payment_status',
        'paid_amount', 'remaining_amount', 'payment_proof_path', 'final_proof_path',
        'status', 'production_progress', 'courier_name', 'tracking_number'
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function template() { return $this->belongsTo(CustomDesignTemplate::class, 'custom_design_template_id'); }
    public function items() { return $this->hasMany(OrderItem::class); }

    public function getFormattedWhatsappAttribute(): string
    {
        $phone = preg_replace('/[^0-9]/', '', $this->whatsapp_number);
        return str_starts_with($phone, '0') ? '62' . substr($phone, 1) : $phone;
    }
}