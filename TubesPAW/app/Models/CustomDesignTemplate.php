<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomDesignTemplate extends Model
{
    protected $fillable = [
        'code',
        'name',
        'sleeve_type',
        'fit_type',
        'default_color',
        'accent_color',
        'base_price',
        'description',
    ];
}
