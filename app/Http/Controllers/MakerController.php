<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Seller;
use Illuminate\View\View;

class MakerController extends Controller
{
    public function index(): View
    {
        return view('makers.index', [
            'makers' => Seller::withCount(['products' => fn ($q) => $q->where('is_active', true)])
                ->with(['products' => fn ($q) => $q->where('is_active', true)->orderByDesc('rating')])
                ->orderBy('store_name')->get(),
        ]);
    }

    public function show(Seller $seller): View
    {
        $products = $seller->products()->with('seller')->where('is_active', true)->orderByDesc('is_featured')->orderByDesc('rating')->get();

        return view('makers.show', [
            'maker' => $seller,
            'products' => $products,
            'rating' => round((float) Review::whereIn('product_id', $products->pluck('id'))->avg('rating'), 1),
            'reviewCount' => Review::whereIn('product_id', $products->pluck('id'))->count(),
            'reviews' => Review::with('product')->whereIn('product_id', $products->pluck('id'))->where('rating', '>=', 4)->latest()->limit(3)->get(),
        ]);
    }
}
