<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['sku', 'name', 'category', 'price', 'stock', 'badge', 'color_hex', 'image_path', 'description'];
}