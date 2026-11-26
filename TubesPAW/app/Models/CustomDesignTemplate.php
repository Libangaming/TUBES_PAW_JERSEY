<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomDesignTemplate extends Model
{
    protected $fillable = [
        'code', 'name', 'default_color', 'accent_color', 'base_price', 'description'
    ];

    public function customDesigns()
    {
        return $this->hasMany(CustomDesign::class);
    }
}