<?php

namespace App\Http\Controllers;

use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        $featuredProducts = Product::active()->latest()->take(3)->get();
        return view('home.index', compact('featuredProducts'));
    }
}