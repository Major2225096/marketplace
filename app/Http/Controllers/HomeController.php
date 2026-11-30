<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\Seller;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'featured' => Product::with('seller')->available()->where('is_featured', true)->orderByDesc('reviews_count')->limit(8)->get(),
            'newArrivals' => Product::with('seller')->available()->latest('id')->limit(4)->get(),
            'categories' => Category::withCount('products')->with(['products' => fn ($q) => $q->whereNotNull('image_path')->orderByDesc('rating')])->get(),
            'makers' => Seller::whereNotNull('slug')->withCount('products')->orderBy('founded_year')->limit(4)->get(),
            'reviews' => Review::with('product')->where('rating', 5)->whereRaw('length(body) > 80')->latest()->limit(30)->get()->unique('title')->take(3),
            'stats' => [
                'makers' => Seller::count(),
                'products' => Product::where('is_active', true)->count(),
                'rating' => round((float) Review::avg('rating'), 1),
            ],
        ]);
    }
}
