<?php

namespace App\Http\Controllers;

use App\Models\Promotion;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    public function index()
    {
        $locale = session('locale', 'bn');
        $promotions = Promotion::where('is_active', true)->orderBy('sort_order', 'asc')->get();

        return view('promotions', compact('locale', 'promotions'));
    }
}
